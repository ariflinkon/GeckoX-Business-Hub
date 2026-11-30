{{-- Custom software: real-looking application code --}}
<div class="frame !rounded-xl">
    <div class="frame-bar !h-7"><i></i><i></i><i></i><span class="ml-2 font-mono text-[10px] text-paper/40">app/Listeners/OrderPaid.php</span></div>
    <pre class="code overflow-hidden px-4 py-3 !text-[10.5px] [mask-image:linear-gradient(90deg,#000_82%,transparent)] sm:!text-[12px] sm:[mask-image:none]"><span class="n"> 1</span>  <span class="c">// {{ __('site.ui.code_comment') }}</span>
<span class="n"> 2</span>  <span class="k">public function</span> <span class="f">handle</span>(OrderPaid $event): <span class="k">void</span>
<span class="n"> 3</span>  {
<span class="n"> 4</span>      $order = $event->order;
<span class="n"> 5</span>      Stock::<span class="f">reserve</span>($order->items);
<span class="n"> 6</span>      Sms::<span class="f">to</span>($order->phone)->send(<span class="s">'order.paid'</span>);
<span class="n"> 7</span>      Invoice::<span class="f">for</span>($order)->email();
<span class="n"> 8</span>  }</pre>
</div>
