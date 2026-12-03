@props(['post'])

@php
    $blog      = $post->blog;
    $enabled   = $blog && config('devnotes.comments.enabled', true) && $blog->comments_mode !== 'off';
    $moderated = $blog?->comments_mode === 'moderated';
    $total     = $post->comments()->approved()->count();
    $comments  = $post->comments()->approved()->whereNull('parent_id')
                    ->with(['replies' => fn ($q) => $q->approved()->oldest()])
                    ->oldest()->paginate(20, ['*'], 'comments_page')->fragment('comments');
    $bag       = $errors->getBag('comment');
    $me        = auth()->user();
@endphp

@if ($enabled || $total > 0)
<section class="comments" id="comments">

  <h2>Comments <span>({{ $total }})</span></h2>

  @if (session('comment_ok'))
    <div class="cm-alert cm-ok" role="status">{{ session('comment_ok') }}</div>
  @endif

  @forelse ($comments as $c)
    @include('partials.comment', ['c' => $c, 'isReply' => false, 'ownerId' => $blog?->user_id, 'open' => $enabled])

    @foreach ($c->replies as $r)
      @include('partials.comment', ['c' => $r, 'isReply' => true, 'ownerId' => $blog?->user_id, 'open' => $enabled])
    @endforeach
  @empty
    <p class="cm-empty">No comments yet.{{ $enabled ? ' Be the first to share what you think.' : '' }}</p>
  @endforelse

  {{ $comments->links('vendor.pagination.devnotes') }}

  @if ($enabled)
    <form method="POST" action="{{ route('blog.comments.store', [$blog, $post->slug], false) }}" class="cm-form" id="commentForm">
      @csrf
      <h3>Leave a comment</h3>

      <div class="cm-replying" id="cmReplying" hidden>
        Replying to <b id="cmReplyName"></b> · <button type="button" data-reply-cancel>Cancel</button>
      </div>

      @if ($bag->any())
        <div class="cm-alert cm-err" role="alert">
          <ul>@foreach ($bag->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
        </div>
      @endif

      <input type="hidden" name="started" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) now()->timestamp) }}">
      <input type="hidden" name="parent_id" id="cmParent" value="{{ old('parent_id') }}">

      {{-- a trap for bots: people never see or fill this --}}
      <div class="cm-hp" aria-hidden="true">
        <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
      </div>

      @if ($me)
        <p class="cm-as">Commenting as <b>{{ $me->name }}</b></p>
      @else
        <div class="cm-row">
          <div>
            <label for="cm_name">Name <i>*</i></label>
            <input type="text" id="cm_name" name="author_name" maxlength="50" value="{{ old('author_name') }}" required>
          </div>
          <div>
            <label for="cm_email">Email <small>(optional, never shown)</small></label>
            <input type="email" id="cm_email" name="author_email" maxlength="120" value="{{ old('author_email') }}">
          </div>
        </div>
      @endif

      <div>
        <label for="cm_body">Comment <i>*</i></label>
        <textarea id="cm_body" name="body" rows="5" maxlength="2000" required>{{ old('body') }}</textarea>
      </div>

      <div class="cm-foot">
        <small>{{ $moderated ? 'Comments are reviewed by the blog owner before they appear.' : 'Be kind and stay on topic.' }}</small>
        <button type="submit">Post comment</button>
      </div>
    </form>

    @if ($bag->any())
      <script>document.getElementById('commentForm').scrollIntoView({ block: 'center' });</script>
    @endif
  @else
    <p class="cm-empty">Comments are closed on this post.</p>
  @endif

</section>
@endif

@once
  <script>
    document.addEventListener('click', function (e) {
      var form = document.getElementById('commentForm');
      if (!form) return;

      var reply = e.target.closest('[data-reply]');
      if (reply) {
        document.getElementById('cmParent').value = reply.dataset.reply;
        document.getElementById('cmReplyName').textContent = reply.dataset.name;
        document.getElementById('cmReplying').hidden = false;
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        document.getElementById('cm_body').focus();
      }

      if (e.target.closest('[data-reply-cancel]')) {
        document.getElementById('cmParent').value = '';
        document.getElementById('cmReplying').hidden = true;
      }
    });
  </script>
@endonce