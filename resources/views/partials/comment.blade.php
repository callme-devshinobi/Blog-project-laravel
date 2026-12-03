@php $byOwner = $c->user_id && $c->user_id === $ownerId; @endphp

<article class="cm-item {{ $isReply ? 'cm-reply' : '' }}" id="comment-{{ $c->id }}">
  <div class="cm-avatar">{{ $c->initials }}</div>
  <div class="cm-main">
    <div class="cm-head">
      <b>{{ $c->author_name }}</b>
      @if ($byOwner)<span class="cm-badge">Author</span>@endif
      <time datetime="{{ $c->created_at->toIso8601String() }}">{{ $c->created_at->diffForHumans() }}</time>
    </div>
    <div class="cm-body">{!! nl2br(e($c->body)) !!}</div>
    @if ($open && ! $isReply)
      <button type="button" class="cm-link" data-reply="{{ $c->id }}" data-name="{{ $c->author_name }}">Reply</button>
    @endif
  </div>
</article>