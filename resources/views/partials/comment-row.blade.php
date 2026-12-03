@php $badge = ['pending' => 'adm-badge-draft', 'approved' => 'adm-badge-live', 'spam' => 'adm-badge-susp']; @endphp

<div class="cm-mod">
  <div class="cm-mod-top">
    <b>{{ $c->author_name }}</b>
    <span class="adm-badge {{ $badge[$c->status] ?? '' }}" style="margin:0;">{{ ucfirst($c->status) }}</span>
    @if ($c->user_id)<span class="adm-badge adm-badge-admin" style="margin:0;">Signed in</span>@endif
    <span class="cm-mod-meta">{{ $c->created_at->format('M j, Y · H:i') }}</span>
  </div>

  <div class="cm-mod-meta">
    on <a href="{{ route('blog.post', [$c->blog, $c->post->slug]) }}#comments" target="_blank" rel="noopener">{{ $c->post->title }}</a>
    @if ($c->parent) · reply to {{ $c->parent->author_name }}@endif
    @if ($c->author_email) · {{ $c->author_email }}@endif
    @if (! empty($showBlog)) · blog: {{ $c->blog->title }}@endif
  </div>

  <div class="cm-mod-body">{!! nl2br(e($c->body)) !!}</div>

  <div class="cm-mod-actions">
    @if ($c->status !== 'approved')
      <form method="POST" action="{{ route($routes['approve'], $c) }}">
        @csrf
        <button type="submit" class="adm-btn adm-btn-primary">Approve</button>
      </form>
    @endif

    @if ($c->status !== 'spam')
      <form method="POST" action="{{ route($routes['spam'], $c) }}">
        @csrf
        <button type="submit" class="adm-btn adm-btn-warn">Spam</button>
      </form>
    @endif

    <form method="POST" action="{{ route($routes['destroy'], $c) }}"
          onsubmit="return confirm('Delete this comment? Replies to it are deleted too.')">
      @csrf
      @method('DELETE')
      <button type="submit" class="adm-btn adm-btn-danger">Delete</button>
    </form>

    @if (! empty($routes['reply']))
      <details class="cm-reply-box">
        <summary class="adm-btn">Reply</summary>
        <form method="POST" action="{{ route($routes['reply'], $c) }}">
          @csrf
          <textarea name="body" class="adm-input" rows="3" maxlength="2000" required placeholder="Write your reply…"></textarea>
          <button type="submit" class="adm-btn adm-btn-primary">Post reply</button>
        </form>
      </details>
    @endif
  </div>
</div>