<x-dashboard-layout title="Comments">

    @if (session('success'))
      <div class="adm-alert adm-ok">{{ session('success') }}</div>
    @endif
  
    @if ($errors->any())
      <div class="adm-alert adm-err" role="alert">
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif
  
    <div class="db-grid">
  
      <div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
          @foreach (['pending' => 'Waiting', 'approved' => 'Live', 'spam' => 'Spam'] as $key => $label)
            <a href="{{ route('comments', ['status' => $key]) }}"
               style="padding:9px 18px;border-radius:999px;font-weight:600;font-size:14px;border:1px solid var(--border);
                      {{ $status === $key ? 'background:var(--indigo);color:#fff;border-color:var(--indigo);' : 'background:var(--card);color:var(--text);' }}">
              {{ $label }} ({{ $counts[$key] ?? 0 }})
            </a>
          @endforeach
        </div>
  
        <section class="db-panel">
          @forelse ($comments as $c)
            @include('partials.comment-row', [
                'c'      => $c,
                'routes' => ['approve' => 'comments.approve', 'spam' => 'comments.spam', 'destroy' => 'comments.destroy', 'reply' => 'comments.reply'],
            ])
          @empty
            <p class="db-empty">Nothing here.</p>
          @endforelse
        </section>
  
        {{ $comments->links('vendor.pagination.devnotes') }}
      </div>
  
      <aside class="db-right">
        <section class="db-panel">
          <div class="db-panel-head"><h3><span class="db-p-icon">⚙️</span> Comment settings</h3></div>
  
          <form method="POST" action="{{ route('comments.settings') }}" class="adm-actions">
            @csrf
            @method('PUT')
  
            <div>
              <label class="adm-label" for="comments_mode">On your blog</label>
              <select id="comments_mode" name="comments_mode" class="adm-input">
                <option value="moderated" @selected($blog->comments_mode === 'moderated')>Review every comment first</option>
                <option value="open"      @selected($blog->comments_mode === 'open')>Publish comments straight away</option>
                <option value="off"       @selected($blog->comments_mode === 'off')>Turn comments off</option>
              </select>
            </div>
  
            <p>With "review first", a comment only appears after you approve it. Comments with several links are always held back for review, and your own comments and replies always go live.</p>
            <button type="submit" class="adm-btn adm-btn-primary">Save</button>
          </form>
        </section>
      </aside>
  
    </div>
  </x-dashboard-layout>