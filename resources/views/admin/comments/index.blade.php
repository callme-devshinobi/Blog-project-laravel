<x-admin-layout title="Comments">

    @if (session('success'))
      <div class="adm-alert adm-ok">{{ session('success') }}</div>
    @endif
  
    @if ($errors->any())
      <div class="adm-alert adm-err" role="alert">
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif
  
    <div class="db-grid">
  
      <section class="db-panel">
        <div class="db-panel-head">
          <h3><span class="db-p-icon">💬</span> All comments ({{ array_sum($counts->all()) }})</h3>
  
          <form method="GET" action="{{ route('admin.comments') }}" class="adm-filter">
            <input type="search" name="q" value="{{ $q }}" placeholder="Search name, email or text…" aria-label="Search comments">
            <select name="status" onchange="this.form.submit()" aria-label="Filter by status">
              <option value="">Any status</option>
              <option value="pending"  @selected($status === 'pending')>Waiting ({{ $counts['pending'] ?? 0 }})</option>
              <option value="approved" @selected($status === 'approved')>Live ({{ $counts['approved'] ?? 0 }})</option>
              <option value="spam"     @selected($status === 'spam')>Spam ({{ $counts['spam'] ?? 0 }})</option>
            </select>
            <button type="submit">Search</button>
          </form>
        </div>
  
        @forelse ($comments as $c)
          @include('partials.comment-row', [
              'c'        => $c,
              'showBlog' => true,
              'routes'   => ['approve' => 'admin.comments.approve', 'spam' => 'admin.comments.spam', 'destroy' => 'admin.comments.destroy'],
          ])
        @empty
          <p class="db-empty">No comments match that search.</p>
        @endforelse
      </section>
  
      <aside class="db-right">
  
        <section class="db-panel">
          <div class="db-panel-head"><h3><span class="db-p-icon">🌐</span> Whole site</h3></div>
  
          <form method="POST" action="{{ route('admin.comments.toggle') }}" class="adm-actions">
            @csrf
            @method('PUT')
            @php $on = (string) (config('devnotes.comments.enabled', true) ? '1' : '0'); @endphp
            <div>
              <label class="adm-label" for="comments_enabled">Comments on all blogs</label>
              <select id="comments_enabled" name="comments_enabled" class="adm-input">
                <option value="1" @selected($on === '1')>Allowed (each blog chooses)</option>
                <option value="0" @selected($on === '0')>Off everywhere</option>
              </select>
            </div>
            <p>Turning comments off hides the comment form on every post. Existing comments stay saved.</p>
            <button type="submit" class="adm-btn adm-btn-primary">Save</button>
          </form>
        </section>
  
        <section class="db-panel">
          <div class="db-panel-head"><h3><span class="db-p-icon">🧹</span> Clean up</h3></div>
  
          <form method="POST" action="{{ route('admin.comments.clear') }}" class="adm-actions"
                onsubmit="return confirm('Permanently delete every comment marked as spam?')">
            @csrf
            @method('DELETE')
            <p>{{ $counts['spam'] ?? 0 }} comments are marked as spam.</p>
            <button type="submit" class="adm-btn adm-btn-danger">Delete all spam</button>
          </form>
        </section>
  
      </aside>
  
    </div>
  </x-admin-layout>