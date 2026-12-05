import React, { createContext, useState, useContext, useEffect, useCallback } from 'react';
import { getClasses } from '../lecturerApi';

const LecturerContext = createContext();

export const LecturerProvider = ({ children }) => {
  const [classes, setClasses] = useState([]);
  const [activeClass, setActiveClass] = useState(null);

  const loadClasses = useCallback((classList) => {
    const normalized = (classList || []).map((cls) => ({
      ...cls,
      classId: cls.classId ?? cls.id,
      classCode: cls.classCode ?? cls.code,
      className: cls.className ?? `${cls.code || ''} - ${cls.course?.name || cls.name || ''}`.trim(),
      courseName: cls.courseName ?? cls.course?.name ?? cls.name ?? '',
    }));
    setClasses(normalized);
    setActiveClass((prev) => {
      if (prev && normalized.some((c) => c.classId === prev.classId)) {
        return normalized.find((c) => c.classId === prev.classId);
      }
      return normalized.length > 0 ? normalized[0] : null;
    });
  }, []);

  useEffect(() => {
    getClasses()
      .then((items) => {
        if (items.length > 0) {
          loadClasses(items);
        }
      })
      .catch(() => {});
  }, [loadClasses]);

  return (
    <LecturerContext.Provider value={{ classes, activeClass, setActiveClass, loadClasses }}>
      {children}
    </LecturerContext.Provider>
  );
};

export const useLecturerContext = () => useContext(LecturerContext);
