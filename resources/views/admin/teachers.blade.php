@extends('admin.layout')

@section('title', 'Manajemen Guru')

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

    .badge {
        display: inline-flex;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 600;
    }

    .badge-plh {
        background-color: rgba(59, 130, 246, 0.1);
        color: var(--primary-accent);
        border: 1px solid var(--primary-accent);
    }

    .badge-homeroom {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--success);
        border: 1px solid var(--success);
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
    <!-- Teachers List -->
    <div class="glass-card">
        <h2 style="font-size: 18px; font-weight: 600; margin-bottom: 24px;">Daftar Guru</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>NIP</th>
                        <th>Nama Staf</th>
                        <th>Peran</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($teachers as $t)
                        <tr>
                            <td style="font-weight: 600;">{{ $t->nip }}</td>
                            <td>{{ $t->name }}</td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    @if($t->is_plh)
                                        <span class="badge badge-plh">PLH</span>
                                    @endif
                                    @if($t->homeroomClass)
                                        <span class="badge badge-homeroom">Wali Kelas {{ $t->homeroomClass->name }}</span>
                                    @endif
                                    @if(!$t->is_plh && !$t->homeroomClass)
                                        <span style="color: var(--text-secondary); font-size: 12px;">Guru Biasa</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <form action="{{ route('admin.teachers.toggle-plh', $t->id) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="action-btn">
                                        {{ $t->is_plh ? 'Cabut PLH' : 'Jadikan PLH' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.teachers.delete', $t->id) }}" method="POST" class="delete-form" onsubmit="return confirm('Apakah Anda yakin ingin menghapus guru ini? Ini juga akan menghapus akun login-nya.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn delete-btn">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--text-secondary); padding: 32px 0;">
                                Belum ada guru terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Registration Form -->
    <div class="glass-card">
        <h2 style="font-size: 18px; font-weight: 600; margin-bottom: 24px;">Tambah Guru</h2>
        <form action="{{ route('admin.teachers.store') }}" method="POST">
            @csrf
            
            <div class="form-group">
                <label for="teacher-name">Nama Lengkap</label>
                <input type="text" id="teacher-name" name="name" placeholder="Nama Beserta Gelar" required>
            </div>

            <div class="form-group">
                <label for="teacher-nip">Nomor Induk Pegawai (NIP)</label>
                <input type="text" id="teacher-nip" name="nip" placeholder="Contoh: T1001" required>
            </div>

            <div class="form-group">
                <label for="teacher-password">Kata Sandi Akun</label>
                <input type="password" id="teacher-password" name="password" placeholder="Minimal 6 Karakter" required>
            </div>

            <div class="form-group" style="flex-direction: row; align-items: center; gap: 10px; margin-top: 8px;">
                <input type="checkbox" id="teacher-plh" name="is_plh" value="1" style="width: auto;">
                <label for="teacher-plh" style="cursor: pointer;">Tugaskan sebagai Guru PLH</label>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 16px;">Daftarkan Guru</button>
        </form>
    </div>
</div>
@endsection
