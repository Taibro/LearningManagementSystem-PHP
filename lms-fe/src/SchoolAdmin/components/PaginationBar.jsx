import React from 'react';

export default function PaginationBar({ meta, onPageChange }) {
  const page = Number(meta?.pageNumber || 1);
  const totalPages = Math.max(1, Number(meta?.totalPages || 1));
  const totalCount = Number(meta?.totalCount || 0);
  const pageSize = Number(meta?.pageSize || 15);

  if (totalCount === 0) return null;

  const from = (page - 1) * pageSize + 1;
  const to = Math.min(totalCount, page * pageSize);

  const pages = [];
  const start = Math.max(1, page - 2);
  const end = Math.min(totalPages, page + 2);
  for (let i = start; i <= end; i += 1) {
    pages.push(i);
  }

  return (
    <div className="pg">
      <span>
        Hiển thị <strong>{from}</strong>–<strong>{to}</strong> / <strong>{totalCount}</strong> bản ghi
      </span>

      <div className="pg-btns">
        <button
          type="button"
          className="pg-btn"
          disabled={page <= 1}
          onClick={() => onPageChange(page - 1)}
        >
          ‹
        </button>
        {pages.map((p) => (
          <button
            key={p}
            type="button"
            className={`pg-btn ${p === page ? 'act' : ''}`}
            onClick={() => onPageChange(p)}
          >
            {p}
          </button>
        ))}
        <button
          type="button"
          className="pg-btn"
          disabled={page >= totalPages}
          onClick={() => onPageChange(page + 1)}
        >
          ›
        </button>
      </div>
    </div>
  );
}
