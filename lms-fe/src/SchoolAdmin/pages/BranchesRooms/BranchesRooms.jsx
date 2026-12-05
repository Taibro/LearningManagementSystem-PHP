import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Building, Save } from 'lucide-react';
import {
  getBranches,
  getRooms,
  createBranch,
  updateBranch,
  deleteBranch,
  createRoom,
  updateRoom,
  deleteRoom,
} from '../../schoolAdminApi';

export default function BranchesRooms() {
  const [branches, setBranches] = useState([]);
  const [rooms, setRooms] = useState([]);
  const [toast, setToast] = useState(null);

  const [branchModalOpen, setBranchModalOpen] = useState(false);
  const [roomModalOpen, setRoomModalOpen] = useState(false);

  const [currentBranch, setCurrentBranch] = useState({
    id: null,
    code: '',
    name: '',
    address: '',
    phone: '',
    isActive: true,
  });
  const [currentRoom, setCurrentRoom] = useState({
    id: null,
    branchId: '',
    code: '',
    name: '',
    building: '',
    floor: 1,
    roomType: 'LECTURE',
    capacity: 60,
    isActive: true,
  });

  const showToast = (msg, type = 'success') => {
    setToast({ msg, type });
    setTimeout(() => setToast(null), 3000);
  };

  const loadData = useCallback(async () => {
    try {
      const [brList, rmList] = await Promise.all([getBranches(), getRooms()]);
      setBranches(brList);
      setRooms(rmList);
    } catch {
      showToast('Lỗi khi tải dữ liệu cơ sở và phòng học!', 'error');
    }
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const branchNameByNumericId = useMemo(() => {
    const map = new Map();
    branches.forEach((b) => map.set(Number(b.numericId), b.name));
    return map;
  }, [branches]);

  const handleSaveBranch = async () => {
    try {
      if (currentBranch.id) {
        await updateBranch(currentBranch.id, {
          name: currentBranch.name,
          address: currentBranch.address || null,
          phone: currentBranch.phone || null,
          isActive: Boolean(currentBranch.isActive),
        });
        showToast('Cập nhật cơ sở thành công!');
      } else {
        await createBranch({
          code: currentBranch.code,
          name: currentBranch.name,
          address: currentBranch.address || null,
          phone: currentBranch.phone || null,
          isActive: Boolean(currentBranch.isActive),
        });
        showToast('Thêm cơ sở thành công!');
      }
      setBranchModalOpen(false);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi lưu cơ sở!', 'error');
    }
  };

  const handleDeleteBranch = async (id) => {
    if (!window.confirm('Bạn có chắc muốn xóa cơ sở này?')) return;
    try {
      await deleteBranch(id);
      showToast('Đã xóa cơ sở!');
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi xóa cơ sở!', 'error');
    }
  };

  const openBranchModal = (branch = null) => {
    setCurrentBranch(
      branch
        ? { ...branch }
        : { id: null, code: '', name: '', address: '', phone: '', isActive: true }
    );
    setBranchModalOpen(true);
  };

  const handleSaveRoom = async () => {
    try {
      if (currentRoom.id) {
        await updateRoom(currentRoom.id, {
          name: currentRoom.name,
          capacity: Number(currentRoom.capacity),
          roomType: currentRoom.roomType,
          isActive: Boolean(currentRoom.isActive),
        });
        showToast('Cập nhật phòng học thành công!');
      } else {
        await createRoom({
          branchId: currentRoom.branchId ? Number(currentRoom.branchId) : null,
          code: currentRoom.code,
          name: currentRoom.name || currentRoom.code,
          building: currentRoom.building || null,
          floor: currentRoom.floor ? Number(currentRoom.floor) : null,
          capacity: Number(currentRoom.capacity),
          roomType: currentRoom.roomType,
          isActive: Boolean(currentRoom.isActive),
        });
        showToast('Thêm phòng học thành công!');
      }
      setRoomModalOpen(false);
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi lưu phòng học!', 'error');
    }
  };

  const handleDeleteRoom = async (id) => {
    if (!window.confirm('Bạn có chắc muốn xóa phòng học này?')) return;
    try {
      await deleteRoom(id);
      showToast('Đã xóa phòng học!');
      loadData();
    } catch (err) {
      showToast(err?.response?.data?.message || 'Lỗi khi xóa phòng học!', 'error');
    }
  };

  const openRoomModal = (room = null) => {
    setCurrentRoom(
      room
        ? { ...room, branchId: room.branchId || branches[0]?.numericId || '' }
        : {
            id: null,
            branchId: branches[0]?.numericId || '',
            code: '',
            name: '',
            building: '',
            floor: 1,
            roomType: 'LECTURE',
            capacity: 60,
            isActive: true,
          }
    );
    setRoomModalOpen(true);
  };

  const gradients = [
    'linear-gradient(90deg,#1976d2,#42a5f5)',
    'linear-gradient(90deg,#00897b,#4db6ac)',
    'linear-gradient(90deg,#e65100,#ffb74d)',
    'linear-gradient(90deg,#6a1b9a,#ce93d8)',
  ];

  return (
    <div className="page" style={{ position: 'relative' }}>
      {toast && (
        <div
          style={{
            position: 'fixed',
            top: '20px',
            right: '20px',
            zIndex: 9999,
            padding: '12px 20px',
            borderRadius: '4px',
            color: '#fff',
            boxShadow: '0 4px 12px rgba(0,0,0,0.15)',
            background: toast.type === 'success' ? '#4caf50' : '#f44336',
          }}
        >
          {toast.msg}
        </div>
      )}

      <div className="ph" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
        <div>
          <div className="ph-title">Cơ sở &amp; Phòng học</div>
          <div className="ph-sub">Quản lý các cơ sở và phòng học của trường</div>
        </div>
        <div style={{ display: 'flex', gap: '10px' }}>
          <button className="btn btn-ghost" style={{ border: '1px solid #ccc' }} onClick={() => openBranchModal()}>
            + Thêm Cơ sở
          </button>
          <button className="btn btn-blue" onClick={() => openRoomModal()}>
            + Thêm Phòng học
          </button>
        </div>
      </div>

      <div className="grid4 mb4">
        {branches.map((branch, index) => (
          <div className="stat" style={{ cursor: 'pointer' }} key={branch.id} onClick={() => openBranchModal(branch)}>
            <div className="stat-top" style={{ background: gradients[index % gradients.length] }}></div>
            <div className="stat-icon">
              <Building className="w-4 h-4 inline-block mr-2" />
            </div>
            <div className="stat-label">{branch.name}</div>
            <div style={{ fontSize: '11px', color: 'var(--muted)', marginTop: '6px' }}>
              {branch.code} • {branch.address || 'Chưa cập nhật địa chỉ'}
            </div>
            <div style={{ marginTop: '8px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              {branch.isActive ? <span className="badge b-green">Hoạt động</span> : <span className="badge b-gray">Ngưng</span>}
              <button
                className="btn btn-danger btn-xs"
                onClick={(e) => {
                  e.stopPropagation();
                  handleDeleteBranch(branch.id);
                }}
              >
                Xóa
              </button>
            </div>
          </div>
        ))}
      </div>

      <div className="card">
        <div className="card-hd">
          <div className="card-title">Danh sách phòng học</div>
        </div>
        <table className="tbl">
          <thead>
            <tr>
              <th>Mã phòng</th>
              <th>Tên phòng</th>
              <th>Tòa</th>
              <th>Cơ sở</th>
              <th>Loại phòng</th>
              <th>Sức chứa</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            {rooms.map((room) => (
              <tr key={room.id}>
                <td style={{ fontWeight: 700, color: 'var(--blue)' }}>{room.code}</td>
                <td>{room.name}</td>
                <td>{room.building || '—'}</td>
                <td>{branchNameByNumericId.get(Number(room.branchId)) || '—'}</td>
                <td><span className="badge b-blue">{room.roomType}</span></td>
                <td><strong>{room.capacity}</strong></td>
                <td>
                  {room.isActive ? (
                    <span className="badge b-green">Active</span>
                  ) : (
                    <span className="badge b-gray">Inactive</span>
                  )}
                </td>
                <td>
                  <div style={{ display: 'flex', gap: '4px' }}>
                    <button className="btn btn-ghost btn-xs" onClick={() => openRoomModal(room)}>Sửa</button>
                    <button className="btn btn-danger btn-xs" onClick={() => handleDeleteRoom(room.id)}>Xóa</button>
                  </div>
                </td>
              </tr>
            ))}
            {rooms.length === 0 && (
              <tr>
                <td colSpan="8" style={{ textAlign: 'center' }}>Chưa có phòng học nào</td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      {branchModalOpen && (
        <div className="ov open">
          <div className="modal">
            <div className="modal-hd">
              <span className="modal-title">{currentBranch.id ? 'Sửa Cơ sở' : 'Thêm Cơ sở'}</span>
              <button className="close-btn" onClick={() => setBranchModalOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Mã cơ sở</label>
                  <input
                    className="fc"
                    disabled={Boolean(currentBranch.id)}
                    value={currentBranch.code}
                    onChange={(e) => setCurrentBranch({ ...currentBranch, code: e.target.value })}
                    placeholder="VD: CS1"
                  />
                </div>
                <div className="fg">
                  <label className="fl">Tên cơ sở</label>
                  <input
                    className="fc"
                    value={currentBranch.name}
                    onChange={(e) => setCurrentBranch({ ...currentBranch, name: e.target.value })}
                    placeholder="VD: Cơ sở Lê Trọng Tấn"
                  />
                </div>
              </div>
              <div className="fg">
                <label className="fl">Địa chỉ</label>
                <input
                  className="fc"
                  value={currentBranch.address || ''}
                  onChange={(e) => setCurrentBranch({ ...currentBranch, address: e.target.value })}
                />
              </div>
              <div className="fg">
                <label className="fl">Điện thoại</label>
                <input
                  className="fc"
                  value={currentBranch.phone || ''}
                  onChange={(e) => setCurrentBranch({ ...currentBranch, phone: e.target.value })}
                />
              </div>
              <div className="fg" style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <input
                  type="checkbox"
                  checked={Boolean(currentBranch.isActive)}
                  onChange={(e) => setCurrentBranch({ ...currentBranch, isActive: e.target.checked })}
                />
                <label>Đang hoạt động</label>
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setBranchModalOpen(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleSaveBranch}>
                <Save className="w-4 h-4 inline-block mr-2" /> Lưu
              </button>
            </div>
          </div>
        </div>
      )}

      {roomModalOpen && (
        <div className="ov open">
          <div className="modal">
            <div className="modal-hd">
              <span className="modal-title">{currentRoom.id ? 'Sửa Phòng học' : 'Thêm Phòng học'}</span>
              <button className="close-btn" onClick={() => setRoomModalOpen(false)}>×</button>
            </div>
            <div className="modal-body">
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Cơ sở</label>
                  <select
                    className="fc"
                    disabled={Boolean(currentRoom.id)}
                    value={currentRoom.branchId || ''}
                    onChange={(e) => setCurrentRoom({ ...currentRoom, branchId: e.target.value })}
                  >
                    <option value="">-- Chọn cơ sở --</option>
                    {branches.map((br) => (
                      <option key={br.id} value={br.numericId}>{br.name}</option>
                    ))}
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Tòa nhà</label>
                  <input
                    className="fc"
                    disabled={Boolean(currentRoom.id)}
                    value={currentRoom.building || ''}
                    onChange={(e) => setCurrentRoom({ ...currentRoom, building: e.target.value })}
                    placeholder="A, B, C..."
                  />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Mã phòng (*)</label>
                  <input
                    className="fc"
                    disabled={Boolean(currentRoom.id)}
                    value={currentRoom.code}
                    onChange={(e) => setCurrentRoom({ ...currentRoom, code: e.target.value })}
                    placeholder="VD: A101"
                  />
                </div>
                <div className="fg">
                  <label className="fl">Tên phòng (*)</label>
                  <input
                    className="fc"
                    value={currentRoom.name}
                    onChange={(e) => setCurrentRoom({ ...currentRoom, name: e.target.value })}
                    placeholder="VD: Phòng học A101"
                  />
                </div>
              </div>
              <div className="grid2">
                <div className="fg">
                  <label className="fl">Loại phòng</label>
                  <select
                    className="fc"
                    value={currentRoom.roomType}
                    onChange={(e) => setCurrentRoom({ ...currentRoom, roomType: e.target.value })}
                  >
                    <option value="LECTURE">LECTURE (Lý thuyết)</option>
                    <option value="LAB">LAB (Thực hành)</option>
                    <option value="HALL">HALL (Hội trường)</option>
                  </select>
                </div>
                <div className="fg">
                  <label className="fl">Sức chứa</label>
                  <input
                    type="number"
                    className="fc"
                    min="1"
                    value={currentRoom.capacity}
                    onChange={(e) => setCurrentRoom({ ...currentRoom, capacity: parseInt(e.target.value, 10) || 1 })}
                  />
                </div>
              </div>
              <div className="fg" style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <input
                  type="checkbox"
                  checked={Boolean(currentRoom.isActive)}
                  onChange={(e) => setCurrentRoom({ ...currentRoom, isActive: e.target.checked })}
                />
                <label>Đang hoạt động</label>
              </div>
            </div>
            <div className="modal-ft">
              <button className="btn btn-ghost" onClick={() => setRoomModalOpen(false)}>Hủy</button>
              <button className="btn btn-blue" onClick={handleSaveRoom}>
                <Save className="w-4 h-4 inline-block mr-2" /> Lưu
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
