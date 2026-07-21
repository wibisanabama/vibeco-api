@extends('admin.layout')

@section('title', 'Ringkasan Dashboard')

@section('styles')
<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 24px;
        margin-bottom: 40px;
    }

    .stat-card {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .stat-label {
        font-size: 13px;
        color: var(--text-secondary);
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .stat-value {
        font-size: 32px;
        font-weight: 700;
        color: #ffffff;
    }

    .stat-desc {
        font-size: 12px;
        color: var(--text-secondary);
    }

    /* Submissions Table */
    .table-container {
        margin-top: 24px;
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

    tr:hover td {
        background-color: rgba(255, 255, 255, 0.02);
    }

    .badge {
        display: inline-flex;
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .badge-pending {
        background-color: rgba(245, 158, 11, 0.1);
        color: #f59e0b;
        border: 1px solid #f59e0b;
    }

    .badge-approved {
        background-color: rgba(16, 185, 129, 0.1);
        color: #10b981;
        border: 1px solid #10b981;
    }

    .badge-rejected {
        background-color: rgba(239, 68, 68, 0.1);
        color: #ef4444;
        border: 1px solid #ef4444;
    }

    .badge-adjusted {
        background-color: var(--primary-glow);
        color: var(--primary-accent);
        border: 1px solid var(--primary-accent);
    }
</style>
@endsection

@section('content')
<div class="stats-grid">
    <div class="glass-card stat-card">
        <div class="stat-label">Total Kelas</div>
        <div class="stat-value">{{ $stats['classes'] }}</div>
        <div class="stat-desc">Jumlah kelas yang aktif</div>
    </div>
    <div class="glass-card stat-card">
        <div class="stat-label">Total Guru</div>
        <div class="stat-value">{{ $stats['teachers'] }}</div>
        <div class="stat-desc">Daftar staf pengajar terdaftar</div>
    </div>
    <div class="glass-card stat-card">
        <div class="stat-label">Total Siswa</div>
        <div class="stat-value">{{ $stats['students'] }}</div>
        <div class="stat-desc">Jumlah murid yang terdata</div>
    </div>
    <div class="glass-card stat-card">
        <div class="stat-label">Laporan Piket Hari Ini</div>
        <div class="stat-value">{{ $stats['submissions'] }}</div>
        <div class="stat-desc">Unggahan laporan kebersihan hari ini</div>
    </div>
</div>

<div class="glass-card">
    <h2 style="font-size: 18px; font-weight: 600; margin-bottom: 8px;">Aktivitas Piket Terbaru</h2>
    <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 24px;">Berikut adalah daftar 10 pengunggahan laporan piket terbaru oleh siswa.</p>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th>Tanggal Unggah</th>
                    <th>Skor AI</th>
                    <th>Skor Akhir</th>
                    <th>Status</th>
                    <th>Diverifikasi Oleh</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentSubmissions as $sub)
                    <tr>
                        <td>
                            <div style="font-weight: 500;">{{ $sub->student->name }}</div>
                            <div style="font-size: 12px; color: var(--text-secondary);">NIS: {{ $sub->student->nis }}</div>
                        </td>
                        <td>{{ $sub->schoolClass->name }}</td>
                        <td>{{ $sub->submission_date->format('d M Y') }}</td>
                        <td style="font-weight: 600;">{{ $sub->ai_score ?? '-' }}</td>
                        <td style="font-weight: 700; color: var(--primary-accent);">{{ $sub->final_score ?? '-' }}</td>
                        <td>
                            @if($sub->status === 'pending')
                                <span class="badge badge-pending">Menunggu</span>
                            @elseif($sub->status === 'approved')
                                <span class="badge badge-approved">Disetujui</span>
                            @elseif($sub->status === 'rejected')
                                <span class="badge badge-rejected">Ditolak</span>
                            @elseif($sub->status === 'adjusted')
                                <span class="badge badge-adjusted">Disesuaikan</span>
                            @else
                                <span class="badge badge-pending">{{ $sub->status }}</span>
                            @endif
                        </td>
                        <td>
                            @if($sub->verifier)
                                <span>{{ $sub->verifier->name }}</span>
                            @else
                                <span style="color: var(--text-secondary); font-style: italic;">Belum diverifikasi</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 32px 0;">
                            Tidak ada aktivitas unggah piket baru.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
