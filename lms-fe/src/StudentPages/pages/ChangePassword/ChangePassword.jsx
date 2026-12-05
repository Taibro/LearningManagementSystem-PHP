import React from 'react';
import ChangePasswordPanel from '../../../components/ChangePasswordPanel';

export default function ChangePassword() {
  return (
    <div className="page active">
      <div className="page-title">Đổi mật khẩu</div>
      <ChangePasswordPanel portal="student" title="Thay đổi mật khẩu tài khoản sinh viên" />
    </div>
  );
}
