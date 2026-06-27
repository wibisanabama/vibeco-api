@extends('admin.layout')

@section('title', 'Manajemen Siswa')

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

    .filter-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        gap: 16px;
    }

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
        background-color: rgba(31, 41, 55, 0.5);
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
    <!-- Students List -->
    <div class="glass-card">
        <div class="filter-bar">
            <h2 style="font-size: 18px; font-weight: 600;">Daftar Siswa</h2>
            
            <form action="{{ route('admin.students') }}" method="GET" style="display: flex; gap: 8px;">
                <select name="school_class_id" style="padding: 6px 12px; width: auto; font-size: 13px;" onchange="this.form.submit()">
                    <option value="">-- Semua Kelas --</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ request('school_class_id') == $class->id ? 'selected' : '' }}>
                            Kelas {{ $class->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Kelas</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $s)
                        <tr>
                            <td style="font-weight: 600;">{{ $s->nis }}</td>
                            <td>{{ $s->name }}</td>
                            <td>Kelas {{ $s->schoolClass->name }}</td>
                            <td style="text-align: right;">
                                <form action="{{ route('admin.students.delete', $s->id) }}" method="POST" class="delete-form" onsubmit="return confirm('Apakah Anda yakin ingin menghapus siswa ini? Akun login siswa juga akan dihapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn delete-btn">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--text-secondary); padding: 32px 0;">
                                Tidak ada siswa terdaftar pada kelas yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Registration Form -->
    <div class="glass-card">
        <h2 style="font-size: 18px; font-weight: 600; margin-bottom: 24px;">Registrasi Siswa</h2>
        <form action="{{ route('admin.students.store') }}" method="POST">
            @csrf
            
            <div class="form-group">
                <label for="student-name">Nama Lengkap Siswa</label>
                <input type="text" id="student-name" name="name" placeholder="Nama Murid" required>
            </div>

            <div class="form-group">
                <label for="student-nis">Nomor Induk Siswa (NIS)</label>
                <input type="text" id="student-nis" name="nis" placeholder="Contoh: 10001" required>
            </div>

            <div class="form-group">
                <label for="student-class">Penempatan Kelas</label>
                <select id="student-class" name="school_class_id" required>
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="student-password">Kata Sandi Akun</label>
                <input type="password" id="student-password" name="password" placeholder="Minimal 6 Karakter" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 16px;">Daftarkan Siswa</button>
        </form>
    </div>
</div>
@endsection
