@extends('admin.layout')

@section('title', 'Pengaturan Aplikasi')

@section('styles')
<style>
    .split-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 32px;
        align-items: start;
    }

    @media (max-width: 992px) {
        .split-layout {
            grid-template-columns: 1fr;
        }
    }

    .form-group {
        margin-bottom: 20px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    label {
        font-size: 13px;
        font-weight: 500;
        color: var(--text-secondary);
    }

    input {
        width: 100%;
        padding: 10px 14px;
        background-color: rgba(31, 41, 55, 0.5);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        color: #ffffff;
        font-size: 14px;
        outline: none;
    }

    input:focus {
        border-color: var(--primary-accent);
    }

    .table-container {
        margin-top: 16px;
        overflow-x: auto;
        max-height: 300px;
        overflow-y: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    th {
        padding: 12px;
        font-size: 12px;
        font-weight: 600;
        color: var(--text-secondary);
        border-bottom: 1px solid var(--border-color);
        text-transform: uppercase;
    }

    td {
        padding: 12px;
        font-size: 13px;
        border-bottom: 1px solid var(--border-color);
    }

    .action-btn {
        padding: 4px 8px;
        font-size: 11px;
        border-radius: 4px;
        cursor: pointer;
        background-color: transparent;
        border: 1px solid var(--border-color);
        color: var(--text-secondary);
        transition: all 0.2s ease;
    }

    .action-btn:hover {
        color: var(--danger);
        border-color: var(--danger);
        background-color: rgba(239, 68, 68, 0.1);
    }
</style>
@endsection

@section('content')
<div class="split-layout">
    <!-- Parameter settings -->
    <div class="glass-card">
        <h2 style="font-size: 18px; font-weight: 600; margin-bottom: 24px;">Konfigurasi Parameter</h2>
        
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            
            <div class="form-row">
                <div class="form-group">
                    <label for="start-time">Jam Mulai Upload</label>
                    <input type="text" id="start-time" name="upload_start_time" value="{{ $settings['upload_start_time'] }}" placeholder="Contoh: 06:00" required>
                </div>
                <div class="form-group">
                    <label for="end-time">Jam Selesai Upload</label>
                    <input type="text" id="end-time" name="upload_end_time" value="{{ $settings['upload_end_time'] }}" placeholder="Contoh: 08:00" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="lat">Latitude Lokasi Sekolah</label>
                    <input type="text" id="lat" name="school_latitude" value="{{ $settings['school_latitude'] }}" placeholder="Contoh: -6.200000" required>
                </div>
                <div class="form-group">
                    <label for="lng">Longitude Lokasi Sekolah</label>
                    <input type="text" id="lng" name="school_longitude" value="{{ $settings['school_longitude'] }}" placeholder="Contoh: 106.816666" required>
                </div>
            </div>

            <div class="form-group">
                <label for="radius">Radius Geofence (Meter)</label>
                <input type="number" id="radius" name="school_radius" value="{{ $settings['school_radius'] }}" placeholder="Contoh: 100" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 16px;">Simpan Perubahan</button>
        </form>
    </div>

    <!-- Holidays settings -->
    <div class="glass-card">
        <h2 style="font-size: 18px; font-weight: 600; margin-bottom: 24px;">Manajemen Hari Libur</h2>
        
        <!-- Add Holiday form -->
        <form action="{{ route('admin.settings.holidays.store') }}" method="POST" style="margin-bottom: 32px;">
            @csrf
            <div class="form-row">
                <div class="form-group">
                    <label for="holiday-date">Tanggal Libur</label>
                    <input type="date" id="holiday-date" name="date" required>
                </div>
                <div class="form-group">
                    <label for="holiday-name">Keterangan Libur</label>
                    <input type="text" id="holiday-name" name="name" placeholder="Contoh: Hari Raya" required>
                </div>
            </div>
            <button type="submit" class="btn" style="width: 100%; margin-top: 4px; background-color: rgba(255, 255, 255, 0.05); border: 1px solid var(--border-color); color: #ffffff;">
                Tambah Hari Libur
            </button>
        </form>

        <!-- Holiday list -->
        <h3 style="font-size: 14px; font-weight: 600; margin-bottom: 12px;">Daftar Libur Terdaftar</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($holidays as $h)
                        <tr>
                            <td style="font-weight: 500;">{{ \Carbon\Carbon::parse($h->date)->format('d M Y') }}</td>
                            <td>{{ $h->name }}</td>
                            <td style="text-align: right;">
                                <form action="{{ route('admin.settings.holidays.delete', $h->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Hapus hari libur ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align: center; color: var(--text-secondary); padding: 24px 0;">
                                Belum ada hari libur yang didaftarkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
