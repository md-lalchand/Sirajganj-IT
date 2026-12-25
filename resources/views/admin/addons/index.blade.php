@extends('admin.layout')
@section('title', 'Add-on install')
@section('content')
<h1>Add-on install</h1>
<section class="section">
    <h2>Trusted package upload</h2>
    @if(!$signingKeyConfigured)
        <p class="error">CMS_ADDON_PUBLIC_KEY configure না করা পর্যন্ত add-on install বন্ধ থাকবে।</p>
    @else
        <p class="small">শুধু trusted publisher-এর signed ZIP install/update করুন। Add-on-এর PHP code server-এ চালু হবে। ZIP থেকে Composer dependency install হয় না। Update-এর version বর্তমান version-এর চেয়ে নতুন হতে হবে।</p>
        <form method="post" action="{{ route('admin.addons.install') }}" enctype="multipart/form-data">
            @csrf
            <div class="field"><label for="addon">Signed add-on ZIP (সর্বোচ্চ 10 MB)</label><input id="addon" type="file" name="addon" accept=".zip,application/zip" required></div>
            <button type="submit">Install add-on</button>
        </form>
    @endif
</section>
<section class="section">
    <h2>Installed add-ons</h2>
    @if($addons === [])
        <p class="small">কোনো add-on install করা হয়নি।</p>
    @else
        <table><thead><tr><th>নাম</th><th>Slug</th><th>Active version</th><th>Actions</th></tr></thead><tbody>
        @foreach($addons as $addon)
            <tr>
                <td>{{ $addon['name'] }}<p class="small">{{ $addon['provider'] }}</p></td>
                <td>{{ $addon['slug'] }}</td>
                <td>{{ $addon['version'] }}</td>
                <td>
                    @if($signingKeyConfigured)
                        <form method="post" action="{{ route('admin.addons.update', $addon['slug']) }}" enctype="multipart/form-data">
                            @csrf
                            <div class="field"><label for="update-{{ $addon['slug'] }}">Signed update ZIP</label><input id="update-{{ $addon['slug'] }}" type="file" name="addon" accept=".zip,application/zip" required></div>
                            <button type="submit">Update</button>
                        </form>
                    @endif
                    @if(count($addon['versions'] ?? []) > 1)
                        <form method="post" action="{{ route('admin.addons.rollback', $addon['slug']) }}">
                            @csrf
                            <div class="field"><label for="rollback-{{ $addon['slug'] }}">Rollback version</label><select id="rollback-{{ $addon['slug'] }}" name="version" required>
                                @foreach(array_keys($addon['versions']) as $version)
                                    @if($version !== $addon['version'])<option value="{{ $version }}">{{ $version }}</option>@endif
                                @endforeach
                            </select></div>
                            <button type="submit">Rollback</button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('admin.addons.destroy', $addon['slug']) }}">
                        @csrf @method('delete')
                        <div class="field"><label for="confirm-{{ $addon['slug'] }}">Uninstall (type slug to confirm)</label><input id="confirm-{{ $addon['slug'] }}" name="confirm_slug" required></div>
                        <button class="button danger" type="submit">Uninstall</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody></table>
    @endif
</section>
<a class="button muted" href="{{ route('admin.dashboard') }}">Dashboard-এ ফিরুন</a>
@endsection
