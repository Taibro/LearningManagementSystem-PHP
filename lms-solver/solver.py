import hashlib
import hmac
from typing import Any

from ortools.sat.python import cp_model
from pydantic import BaseModel, Field

EntityId = str | int


class ClassItem(BaseModel):
    id: EntityId
    student_count: int = Field(ge=1)
    required_room_type: str
    eligible_teacher_ids: list[EntityId]


class RoomItem(BaseModel):
    id: EntityId
    capacity: int = Field(ge=1)
    room_type: str


class TeacherItem(BaseModel):
    id: EntityId
    max_classes: int = Field(default=5, ge=0)


class SlotItem(BaseModel):
    day_of_week: int = Field(ge=2, le=8)
    start_period: int = Field(ge=1)
    end_period: int = Field(ge=1)
    penalty: int = Field(default=0, ge=0)


class SolveRequest(BaseModel):
    job_id: str
    semester_id: EntityId
    callback_url: str
    time_limit_seconds: int = Field(default=60, ge=5, le=150)
    classes: list[ClassItem]
    rooms: list[RoomItem]
    teachers: list[TeacherItem]
    slots: list[SlotItem]


def sign_payload(body_bytes: bytes, webhook_secret: str) -> str:
    """Return lowercase hex HMAC-SHA256 digest for webhook verification."""
    return hmac.new(
        webhook_secret.encode("utf-8"),
        body_bytes,
        hashlib.sha256,
    ).hexdigest()


def _room_matches(room_type: str, required_room_type: str) -> bool:
    """Check whether a room type satisfies the class requirement."""
    normalized_room = room_type.strip().upper()
    normalized_required = required_room_type.strip().upper()
    if normalized_room == normalized_required:
        return True
    # Hall rooms can host general lecture classes when exact lecture rooms are scarce.
    return normalized_required == "LECTURE" and normalized_room == "HALL"


def run_cpsat_solver(req: SolveRequest) -> dict[str, Any]:
    """Solve course timetable assignment using Google OR-Tools CP-SAT."""
    model = cp_model.CpModel()

    x: dict[tuple[int, int, int, int], cp_model.IntVar] = {}
    class_vars: dict[int, list[cp_model.IntVar]] = {c_idx: [] for c_idx in range(len(req.classes))}
    room_slot_vars: dict[tuple[int, int], list[cp_model.IntVar]] = {}
    teacher_slot_vars: dict[tuple[int, int], list[cp_model.IntVar]] = {}
    teacher_vars: dict[int, list[cp_model.IntVar]] = {t_idx: [] for t_idx in range(len(req.teachers))}

    unscheduled: dict[int, cp_model.IntVar] = {}
    objective_terms: list[Any] = []

    for c_idx, cls in enumerate(req.classes):
        eligible_teachers = {str(tid) for tid in cls.eligible_teacher_ids}
        unscheduled[c_idx] = model.NewBoolVar(f"unscheduled_{c_idx}")
        objective_terms.append(unscheduled[c_idx] * 100_000)

        for r_idx, room in enumerate(req.rooms):
            if room.capacity < cls.student_count:
                continue
            if not _room_matches(room.room_type, cls.required_room_type):
                continue

            waste_penalty = int(100 * (room.capacity - cls.student_count) / room.capacity)

            for t_idx, teacher in enumerate(req.teachers):
                if str(teacher.id) not in eligible_teachers:
                    continue

                for s_idx, slot in enumerate(req.slots):
                    var = model.NewBoolVar(f"x_{c_idx}_{r_idx}_{t_idx}_{s_idx}")
                    x[(c_idx, r_idx, t_idx, s_idx)] = var
                    class_vars[c_idx].append(var)
                    room_slot_vars.setdefault((r_idx, s_idx), []).append(var)
                    teacher_slot_vars.setdefault((t_idx, s_idx), []).append(var)
                    teacher_vars[t_idx].append(var)
                    total_penalty = waste_penalty + slot.penalty
                    if total_penalty > 0:
                        objective_terms.append(var * total_penalty)

        # Hard constraint 1: each class is assigned at most once, or marked unscheduled.
        if class_vars[c_idx]:
            model.Add(sum(class_vars[c_idx]) + unscheduled[c_idx] == 1)
        else:
            model.Add(unscheduled[c_idx] == 1)

    # Hard constraint 2: no room overlap in the same slot.
    for vars_in_room_slot in room_slot_vars.values():
        if len(vars_in_room_slot) > 1:
            model.Add(sum(vars_in_room_slot) <= 1)

    # Hard constraint 3: no teacher overlap in the same slot.
    for vars_in_teacher_slot in teacher_slot_vars.values():
        if len(vars_in_teacher_slot) > 1:
            model.Add(sum(vars_in_teacher_slot) <= 1)

    # Hard constraint 4: respect each teacher's maximum class load.
    for t_idx, teacher in enumerate(req.teachers):
        if teacher_vars[t_idx]:
            model.Add(sum(teacher_vars[t_idx]) <= teacher.max_classes)

    model.Minimize(sum(objective_terms))

    solver = cp_model.CpSolver()
    solver.parameters.max_time_in_seconds = float(req.time_limit_seconds)
    solver.parameters.num_search_workers = 4

    status_code = solver.Solve(model)
    status_map = {
        cp_model.OPTIMAL: "OPTIMAL",
        cp_model.FEASIBLE: "FEASIBLE",
        cp_model.INFEASIBLE: "INFEASIBLE",
        cp_model.MODEL_INVALID: "UNKNOWN",
        cp_model.UNKNOWN: "UNKNOWN",
    }
    status_label = status_map.get(status_code, "UNKNOWN")

    assignments: list[dict[str, Any]] = []
    unscheduled_class_ids: list[EntityId] = []

    if status_code in (cp_model.OPTIMAL, cp_model.FEASIBLE):
        for (c_idx, r_idx, t_idx, s_idx), var in x.items():
            if solver.Value(var) == 1:
                slot = req.slots[s_idx]
                assignments.append(
                    {
                        "class_id": req.classes[c_idx].id,
                        "room_id": req.rooms[r_idx].id,
                        "teacher_id": req.teachers[t_idx].id,
                        "day_of_week": slot.day_of_week,
                        "start_period": slot.start_period,
                        "end_period": slot.end_period,
                    }
                )

        for c_idx, cls in enumerate(req.classes):
            if solver.Value(unscheduled[c_idx]) == 1:
                unscheduled_class_ids.append(cls.id)
    else:
        unscheduled_class_ids = [cls.id for cls in req.classes]

    objective_cost = (
        int(round(solver.ObjectiveValue()))
        if status_code in (cp_model.OPTIMAL, cp_model.FEASIBLE)
        else None
    )

    return {
        "job_id": req.job_id,
        "semester_id": req.semester_id,
        "status": status_label,
        "objective_cost": objective_cost,
        "wall_time_seconds": round(solver.WallTime(), 3),
        "assignments": assignments,
        "unscheduled_class_ids": unscheduled_class_ids,
    }
