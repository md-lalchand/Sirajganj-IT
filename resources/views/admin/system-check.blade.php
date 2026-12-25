@extends('admin.layout')
@section('title', 'Production readiness')
@section('content')
<h1>Production readiness</h1>
<p class="small">এই পরীক্ষা secret value দেখায় না এবং live payment, SMTP delivery, S3 permissions বা host cron চালিয়ে নিশ্চিত করে না। Server configuration বদলালে আবার পরীক্ষা করুন।</p>
<section class="section">
    <table><thead><tr><th>Check</th><th>Status</th><th>Details / next step</th></tr></thead><tbody>
    @foreach($checks as $check)
        <tr>
            <td>{{ $check['label'] }}</td>
            <td>{{ $check['ready'] ? 'Ready/configured' : 'Setup required' }}</td>
            <td>{{ $check['detail'] }}</td>
        </tr>
    @endforeach
    </tbody></table>
</section>
<section class="section">
    <h2>Server commands</h2>
    <p><code>php artisan cms:system:check</code> — server-side configuration review</p>
    <p><code>php artisan cms:backup:create</code> — create and verify that both backup disks are available</p>
    <p><code>php artisan migrate --force</code> — run reviewed database migrations during deployment</p>
    <p class="small">Scheduler-এর জন্য প্রতি মিনিটে <code>php artisan schedule:run</code> চালাতে hosting cron configure করুন। Deployment ও migration-এর আগে database এবং <code>storage/app/private</code> backup নিন।</p>
</section>
<a class="button muted" href="{{ route('admin.dashboard') }}">Dashboard-এ ফিরুন</a>
@endsection
