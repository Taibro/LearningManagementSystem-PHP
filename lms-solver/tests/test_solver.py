import hashlib
import hmac

from solver import (
    ClassItem,
    RoomItem,
    SlotItem,
    SolveRequest,
    TeacherItem,
    run_cpsat_solver,
    sign_payload,
)


def _base_request(**overrides) -> SolveRequest:
    defaults = {
        "job_id": "job-test-001",
        "semester_id": "c9c628a8-f460-4ec7-bad3-66f24d6f31d2",
        "callback_url": "https://api.example.com/api/v1/schedules/solver-webhook",
        "time_limit_seconds": 10,
        "classes": [],
        "rooms": [],
        "teachers": [],
        "slots": [],
    }
    defaults.update(overrides)
    return SolveRequest(**defaults)


def test_optimal_assignment_with_uuid_ids() -> None:
    req = _base_request(
        classes=[
            ClassItem(
                id="class-uuid-1",
                student_count=35,
                required_room_type="LECTURE",
                eligible_teacher_ids=["teacher-uuid-1", "teacher-uuid-2"],
            ),
            ClassItem(
                id="class-uuid-2",
                student_count=30,
                required_room_type="LAB",
                eligible_teacher_ids=["teacher-uuid-1", "teacher-uuid-2"],
            ),
        ],
        rooms=[
            RoomItem(id="room-uuid-a", capacity=40, room_type="LECTURE"),
            RoomItem(id="room-uuid-b", capacity=35, room_type="LAB"),
        ],
        teachers=[
            TeacherItem(id="teacher-uuid-1", max_classes=3),
            TeacherItem(id="teacher-uuid-2", max_classes=3),
        ],
        slots=[
            SlotItem(day_of_week=2, start_period=1, end_period=3),
            SlotItem(day_of_week=3, start_period=1, end_period=3),
        ],
    )

    result = run_cpsat_solver(req)

    assert result["job_id"] == "job-test-001"
    assert result["semester_id"] == "c9c628a8-f460-4ec7-bad3-66f24d6f31d2"
    assert result["status"] == "OPTIMAL"
    assert result["unscheduled_class_ids"] == []
    assert len(result["assignments"]) == 2

    room_slots = {
        (a["room_id"], a["day_of_week"], a["start_period"])
        for a in result["assignments"]
    }
    teacher_slots = {
        (a["teacher_id"], a["day_of_week"], a["start_period"])
        for a in result["assignments"]
    }
    assert len(room_slots) == 2
    assert len(teacher_slots) == 2


def test_prefers_tighter_room_capacity() -> None:
    req = _base_request(
        classes=[
            ClassItem(
                id="class-1",
                student_count=35,
                required_room_type="LECTURE",
                eligible_teacher_ids=["teacher-1"],
            )
        ],
        rooms=[
            RoomItem(id="room-small", capacity=40, room_type="LECTURE"),
            RoomItem(id="room-large", capacity=120, room_type="LECTURE"),
        ],
        teachers=[TeacherItem(id="teacher-1", max_classes=5)],
        slots=[SlotItem(day_of_week=2, start_period=1, end_period=3)],
    )

    result = run_cpsat_solver(req)

    assert result["status"] == "OPTIMAL"
    assert result["unscheduled_class_ids"] == []
    assert len(result["assignments"]) == 1
    assert result["assignments"][0]["room_id"] == "room-small"


def test_teacher_max_classes_uses_slack_variable() -> None:
    req = _base_request(
        classes=[
            ClassItem(
                id=f"class-{idx}",
                student_count=25,
                required_room_type="LECTURE",
                eligible_teacher_ids=["teacher-1"],
            )
            for idx in range(1, 4)
        ],
        rooms=[
            RoomItem(id="room-1", capacity=40, room_type="LECTURE"),
            RoomItem(id="room-2", capacity=40, room_type="LECTURE"),
            RoomItem(id="room-3", capacity=40, room_type="LECTURE"),
        ],
        teachers=[TeacherItem(id="teacher-1", max_classes=2)],
        slots=[
            SlotItem(day_of_week=2, start_period=1, end_period=3),
            SlotItem(day_of_week=3, start_period=1, end_period=3),
            SlotItem(day_of_week=4, start_period=1, end_period=3),
        ],
    )

    result = run_cpsat_solver(req)

    assert result["status"] == "OPTIMAL"
    assert len(result["assignments"]) == 2
    assert len(result["unscheduled_class_ids"]) == 1


def test_unmatchable_room_type_marked_unscheduled() -> None:
    req = _base_request(
        classes=[
            ClassItem(
                id="lab-class-1",
                student_count=25,
                required_room_type="LAB",
                eligible_teacher_ids=["teacher-1"],
            )
        ],
        rooms=[RoomItem(id="lecture-room-1", capacity=50, room_type="LECTURE")],
        teachers=[TeacherItem(id="teacher-1", max_classes=5)],
        slots=[SlotItem(day_of_week=2, start_period=1, end_period=3)],
    )

    result = run_cpsat_solver(req)

    assert result["status"] == "OPTIMAL"
    assert result["assignments"] == []
    assert result["unscheduled_class_ids"] == ["lab-class-1"]


def test_sign_payload_hmac_sha256() -> None:
    payload = b'{"job_id":"job-test-001","status":"OPTIMAL"}'
    secret = "super-secret-webhook-key"

    expected = hmac.new(secret.encode("utf-8"), payload, hashlib.sha256).hexdigest()
    assert sign_payload(payload, secret) == expected


def test_prefers_lower_slot_penalty() -> None:
    req = _base_request(
        classes=[
            ClassItem(
                id="class-1",
                student_count=40,
                required_room_type="LECTURE",
                eligible_teacher_ids=["teacher-1"],
            )
        ],
        rooms=[RoomItem(id="room-1", capacity=40, room_type="LECTURE")],
        teachers=[TeacherItem(id="teacher-1", max_classes=5)],
        slots=[
            SlotItem(day_of_week=7, start_period=10, end_period=12, penalty=60),
            SlotItem(day_of_week=2, start_period=1, end_period=3, penalty=0),
        ],
    )

    result = run_cpsat_solver(req)

    assert result["status"] == "OPTIMAL"
    assert result["objective_cost"] == 0
    assert result["assignments"][0]["day_of_week"] == 2
    assert result["assignments"][0]["start_period"] == 1

