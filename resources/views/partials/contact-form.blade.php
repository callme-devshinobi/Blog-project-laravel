{{-- Contact form using the site's own styles. Posts to the page it is on (main site, /@blog/contact, custom domains). --}}
@if (session('contact_sent'))
  <div style="background:#d1f5df;color:#146c2e;padding:12px 16px;border-radius:10px;margin-bottom:16px">{{ session('contact_sent') }}</div>
@endif
@if (session('contact_error'))
  <div style="background:#fde2e2;color:#9b1c1c;padding:12px 16px;border-radius:10px;margin-bottom:16px">{{ session('contact_error') }}</div>
@endif
@if ($errors->any())
  <div style="background:#fde2e2;color:#9b1c1c;padding:12px 16px;border-radius:10px;margin-bottom:16px">{{ $errors->first() }}</div>
@endif

<form action="{{ url()->current() }}" method="POST">
  @csrf
  {{-- spam trap: hidden from people, bots fill it in --}}
  <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">
    <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
  </div>

  <div class="form-row">
    <div class="field">
      <label for="name">Name <i>*</i></label>
      <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Your name" required />
    </div>
    <div class="field">
      <label for="email">Email <i>*</i></label>
      <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required />
    </div>
  </div>
  <div class="field">
    <label for="subject">Subject</label>
    <select id="subject" name="subject">
      @foreach (\App\Http\Controllers\ContactController::SUBJECTS as $key => $label)
        <option value="{{ $key }}" @selected(old('subject') === $key)>{{ $label }}</option>
      @endforeach
    </select>
  </div>
  <div class="field">
    <label for="message">Message <i>*</i></label>
    <textarea id="message" name="message" placeholder="Write your message here…" required>{{ old('message') }}</textarea>
  </div>
  <div class="form-footer">
    <small>{{ $note ?? '' }}</small>
    <button type="submit" class="btn-send">Send message →</button>
  </div>
</form>
