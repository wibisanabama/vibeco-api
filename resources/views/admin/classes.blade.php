@extends('admin.layout')

@section('title', 'Manajemen Kelas')

@section('styles')
<style>
    .split-layout {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 32px;
        align-items: start;
    }

    @media (max-width: 992px) {
        .split-layout {
            grid-template-columns: 1fr;
        }
    }

    /* Table styles */
    .table-container {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    th {
        padding: 16px;
        font-size: 13px;
        font-weight: 600;
        color: var(--text-secondary);
        border-bottom: 1px solid var(--border-color);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    td {
        padding: 16px;
        font-size: 14px;
        border-bottom: 1px solid var(--border-color);
        color: var(--text-primary);
    }

    .form-group {
        margin-bottom: 20px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    label {
        font-size: 13px;
        font-weight: 500;
        color: var(--text-secondary);
    }

    input, select {
        width: 100%;
        padding: 10px 14px;
        background-color: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        color: #ffffff;
        font-size: 14px;
        outline: none;
    }

    input:focus, select:focus {
        border-color: var(--primary-accent);
    }

    .action-btn {
        padding: 6px 12px;
        font-size: 12px;
        border-radius: 6px;
        cursor: pointer;
        background-color: transparent;
        border: 1px solid var(--border-color);
        color: var(--text-secondary);
        transition: all 0.2s ease;
    }

    .action-btn:hover {
        color: #ffffff;
        background-color: rgba(255, 255, 255, 0.05);
    }

    .delete-form {
        display: inline;
    }

    .delete-btn {
        color: var(--danger);
        border-color: rgba(239, 68, 68, 0.2);
    }

    .delete-btn:hover {
        background-color: rgba(239, 68, 68, 0.1);
        border-color: var(--danger);
    }
</style>
@endsection

@section('content')
<div class="split-layout">
    <!-- Class Table -->
    <div class="glass-card">
        <h2 style="font-size: 18px; font-weight: 600; margin-bottom: 24px;">Daftar Kelas</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Nama Kelas</th>
                        <th>Wali Kelas</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classes as $class)
                        <tr>
                            <td style="font-weight: 600;">{{ $class->name }}</td>
                            <td>
                                @if($class->homeroomTeacher)
                                    <span>{{ $class->homeroomTeacher->name }}</span>
                                    <span style="font-size: 12px; color: var(--text-secondary); margin-left: 4px;">({{ $class->homeroomTeacher->nip }})</span>
                                @else
                                    <span style="color: var(--text-secondary); font-style: italic;">Belum diatur</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <button type="button" class="action-btn" onclick="editClass({{ $class->id }}, '{{ $class->name }}', '{{ $class->homeroom_teacher_id }}')">Edit</button>
                                <form action="{{ route('admin.classes.delete', $class->id) }}" method="POST" class="delete-form" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kelas ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn delete-btn">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align: center; color: var(--text-secondary); padding: 32px 0;">
                                Belum ada kelas terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Form -->
    <div class="glass-card">
        <h2 id="form-title" style="font-size: 18px; font-weight: 600; margin-bottom: 24px;">Tambah Kelas</h2>
        <form action="{{ route('admin.classes.store') }}" method="POST">
            @csrf
            <input type="hidden" id="class-id" name="id">
            
            <div class="form-group">
                <label for="class-name">Nama Kelas</label>
                <input type="text" id="class-name" name="name" placeholder="Contoh: X PPLG 1" required>
            </div>

            <div class="form-group">
                <label for="homeroom-teacher">Wali Kelas</label>
                <select id="homeroom-teacher" name="homeroom_teacher_id">
                    <option value="">-- Tanpa Wali Kelas --</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->name }} ({{ $teacher->nip }})</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 12px;">Simpan Kelas</button>
            <button type="button" id="cancel-btn" class="btn" style="width: 100%; margin-top: 8px; background-color: transparent; border: 1px solid var(--border-color); display: none;" onclick="resetForm()">Batal / Tambah Kelas Baru</button>
        </form>
    </div>
</div>

<script>
    function editClass(id, name, teacherId) {
        document.getElementById('form-title').innerText = 'Edit Kelas';
        document.getElementById('class-id').value = id;
        document.getElementById('class-name').value = name;
        document.getElementById('homeroom-teacher').value = teacherId || '';
        document.getElementById('cancel-btn').style.display = 'block';
    }

    function resetForm() {
        document.getElementById('form-title').innerText = 'Tambah Kelas';
        document.getElementById('class-id').value = '';
        document.getElementById('class-name').value = '';
        document.getElementById('homeroom-teacher').value = '';
        document.getElementById('cancel-btn').style.display = 'none';
    }
</script>
@endsection
