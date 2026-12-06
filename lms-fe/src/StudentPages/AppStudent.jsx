import React from 'react';
import { BrowserRouter as Router, Routes, Route, Navigate } from 'react-router-dom';
import './student.css'; 

import MainLayout from './components/Layout/MainLayout';
import Dashboard from './pages/Dashboard/Dashboard';
import StudentInfo from './pages/StudentInfo/StudentInfo';
import Notifications from './pages/Notifications/Notifications';
import Grades from './pages/Grades/Grades';
import WeeklySchedule from './pages/WeeklySchedule/WeeklySchedule';
import ProgressSchedule from './pages/ProgressSchedule/ProgressSchedule';
import Attendance from './pages/Attendance/Attendance';
import ConductScore from './pages/ConductScore/ConductScore';
import Scholarships from './pages/Scholarships/Scholarships';
import Curriculum from './pages/Curriculum/Curriculum';
import CourseRegistration from './pages/CourseRegistration/CourseRegistration';
import StudentDeclaration from './pages/Declaration/StudentDeclaration';
import StudentLogin from './pages/Login/StudentLogin';
import PortalProtectedRoute from '../components/PortalProtectedRoute';
import ClassChat from './pages/ClassChat/ClassChat';
import ChangePassword from './pages/ChangePassword/ChangePassword';
import Materials from './pages/Materials/Materials';
import Surveys from './pages/Surveys/Surveys';

export default function AppStudent({ schoolName }) {
  const basename = schoolName ? `/${schoolName}/student` : '/student';
  return (
    <Router basename={basename}>
      <Routes>
        <Route path="/login" element={<StudentLogin initialSchool={schoolName} />} />
        
        <Route path="/" element={
          <PortalProtectedRoute portal="student" loginPath="/login">
            <MainLayout />
          </PortalProtectedRoute>
        }>
          
          <Route index element={<Navigate to="/dashboard" />} />

          <Route path="dashboard" element={<Dashboard />} />
          <Route path="student-info" element={<StudentInfo />} />
          <Route path="notifications" element={<Notifications />} />
          <Route path="grades" element={<Grades />} />
          <Route path="weekly-schedule" element={<WeeklySchedule />} />
          <Route path="progress-schedule" element={<ProgressSchedule />} />
          <Route path="attendance" element={<Attendance />} />
          <Route path="conduct-score" element={<ConductScore />} />
          <Route path="scholarships" element={<Scholarships />} />
          <Route path="curriculum" element={<Curriculum />} />
          <Route path="course-registration" element={<CourseRegistration />} />
          <Route path="student/course-registration" element={<CourseRegistration />} />
          <Route path="materials" element={<Materials />} />
          <Route path="chat" element={<ClassChat />} />
          <Route path="surveys" element={<Surveys />} />
          <Route path="change-password" element={<ChangePassword />} />
          <Route path="declaration" element={<StudentDeclaration />} />
          <Route path="*" element={<Navigate to="dashboard" replace />} />
        </Route>

      </Routes>
    </Router>
  );
}