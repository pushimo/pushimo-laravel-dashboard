{{-- Two more places to use Pushimo. The pictures are still, drawn with HTML and CSS. --}}
<div class="pm-apps">
  <section class="pm-card pm-app">
    <div class="pm-app__visual">
      <div class="pm-mac" aria-hidden="true"><div class="pm-mac__lid"><div class="pm-mac__screen"><span class="pm-mac__notch"></span>
        <div class="pm-mac__bar"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
        <div class="pm-mac__win"><div class="pm-mac__top"><i></i><i></i><i></i></div><div class="pm-mac__code"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></div>
        <div class="pm-mac__toast"><svg focusable="false"><use href="#logo-mark"/></svg><span><small>{{ $app }}</small><b>Job failed: SendInvoice</b><span>The mail server timed out.</span></span></div>
        <div class="pm-mac__dock"><span><svg focusable="false"><use href="#i-app-files"/></svg></span><span><svg focusable="false"><use href="#i-app-web"/></svg></span><span><svg focusable="false"><use href="#i-app-mail"/></svg></span><span><svg focusable="false"><use href="#i-app-chat"/></svg></span><span><svg focusable="false"><use href="#i-app-code"/></svg></span><span><svg focusable="false"><use href="#i-app-cal"/></svg></span><span><svg focusable="false"><use href="#i-app-music"/></svg></span><span><svg focusable="false"><use href="#i-app-term"/></svg></span><span><svg focusable="false"><use href="#logo-mark"/></svg><b>1</b></span></div>
      </div></div><div class="pm-mac__base"></div></div>
    </div>
    <div class="pm-app__text">
      <h2>Add Pushimo to your desktop</h2>
      <p>See your alerts in the corner of your screen, on Mac and Windows.</p>
      <x-pushimo-dashboard::button :href="$links['desktop']" variant="secondary" external>Get the desktop app</x-pushimo-dashboard::button>
    </div>
  </section>
  <section class="pm-card pm-app">
    <div class="pm-app__visual">
      <div class="pm-browser" aria-hidden="true"><div class="pm-browser__tabs"><i></i><i></i><i></i><b></b></div>
        <div class="pm-browser__bar"><i></i><i></i><b></b><span><svg focusable="false"><use href="#logo-mark"/></svg></span><i></i></div>
        <div class="pm-browser__page"><i></i><i></i><i></i><i></i><i></i></div>
        <div class="pm-browser__pop"><span><svg focusable="false"><use href="#logo-mark"/></svg>Pushimo</span><span>Call the supplier</span><span>Ask about the late delivery</span><span>Send push</span></div>
      </div>
    </div>
    <div class="pm-app__text">
      <h2>Add Pushimo to Chrome</h2>
      <p>Send a page, a link or a note to your phone in one click. Also works in Brave and Edge.</p>
      <x-pushimo-dashboard::button :href="$links['chrome']" variant="secondary" external>Get the extension</x-pushimo-dashboard::button>
    </div>
  </section>
</div>
