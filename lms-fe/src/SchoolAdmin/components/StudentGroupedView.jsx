import React from 'react';
import { ChevronDown, ChevronRight } from 'lucide-react';

/**
 * Reusable expandable Student card container for Admin management pages.
 */
export default function StudentGroupCard({
  group,
  expanded,
  onToggle,
  badges,
  actions,
  children,
}) {
  const initials = (group.studentName || group.studentCode || 'SV')
    .trim()
    .split(/\s+/)
    .slice(-2)
    .map((w) => w[0])
    .join('')
    .toUpperCase() || 'SV';

  return (
    <div
      style={{
        border: `1px solid ${expanded ? '#bfdbfe' : '#e2e8f0'}`,
        borderRadius: '10px',
        overflow: 'hidden',
        background: '#ffffff',
        boxShadow: expanded ? '0 2px 10px rgba(37, 99, 235, 0.08)' : '0 1px 2px rgba(15, 23, 42, 0.03)',
        transition: 'border-color 0.15s ease',
      }}
    >
      <div
        role="button"
        tabIndex={0}
        onClick={onToggle}
        onKeyDown={(e) => {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            onToggle();
          }
        }}
        style={{
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          flexWrap: 'wrap',
          gap: '10px',
          padding: '12px 16px',
          background: expanded ? '#f8fbff' : '#ffffff',
          borderBottom: expanded ? '1px solid #dbeafe' : 'none',
          borderLeft: expanded ? '4px solid #2563eb' : '4px solid transparent',
          cursor: 'pointer',
          userSelect: 'none',
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: '12px', minWidth: '220px' }}>
          <span style={{ color: '#64748b', display: 'inline-flex', alignItems: 'center' }}>
            {expanded ? <ChevronDown className="w-4 h-4" /> : <ChevronRight className="w-4 h-4" />}
          </span>
          <div className="av av-blue" style={{ width: '34px', height: '34px', fontSize: '12px', flexShrink: 0 }}>
            {initials}
          </div>
          <div>
            <div style={{ fontWeight: 700, fontSize: '14px', color: '#0f172a' }}>{group.studentName}</div>
            <div className="mono" style={{ fontSize: '12px', color: '#64748b' }}>
              MSSV: {group.studentCode}
            </div>
          </div>
        </div>

        <div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
          {badges}
          {actions && (
            <div
              onClick={(e) => e.stopPropagation()}
              style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', marginLeft: '4px' }}
            >
              {actions}
            </div>
          )}
        </div>
      </div>

      {expanded && <div style={{ overflowX: 'auto' }}>{children}</div>}
    </div>
  );
}
