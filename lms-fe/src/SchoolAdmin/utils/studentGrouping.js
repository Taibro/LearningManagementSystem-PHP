/**
 * Group flat admin records by student (`studentCode || studentId`).
 * Preserves deterministic sort order by studentCode then studentName.
 */
export function groupRecordsByStudent(items = []) {
  const map = new Map();
  items.forEach((item) => {
    const key = String(item.studentCode || item.studentId || 'UNKNOWN');
    if (!map.has(key)) {
      map.set(key, {
        key,
        studentId: item.studentId || '',
        studentCode: item.studentCode || '—',
        studentName: item.studentName || 'Sinh viên chưa cập nhật',
        items: [],
      });
    }
    const group = map.get(key);
    if (!group.studentId && item.studentId) group.studentId = item.studentId;
    if ((!group.studentName || group.studentName === 'Sinh viên chưa cập nhật') && item.studentName) {
      group.studentName = item.studentName;
    }
    group.items.push(item);
  });

  return Array.from(map.values()).sort((a, b) =>
    String(a.studentCode).localeCompare(String(b.studentCode), 'vi')
  );
}

/**
 * Slice student groups into pages and return metadata compatible with PaginationBar.
 */
export function paginateStudentGroups(groups, page, perPage = 10) {
  const totalCount = groups.length;
  const totalPages = Math.max(1, Math.ceil(totalCount / perPage));
  const safePage = Math.min(Math.max(1, page), totalPages);
  const start = (safePage - 1) * perPage;
  return {
    pagedGroups: groups.slice(start, start + perPage),
    meta: {
      totalCount,
      pageNumber: safePage,
      pageSize: perPage,
      totalPages,
    },
  };
}
