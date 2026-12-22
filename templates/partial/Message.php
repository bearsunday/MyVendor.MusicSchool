<?php
/**
 * @var string $message
 * @var array{class: string, href: string, label: string}|null $back The list to return to; the person's first screen when absent
 */
$link = $back ?? $this->firstScreen();
?>
<section class="notice">
<p class="message" role="alert">{{h $message }}</p>
<p class="notice-next"><a href="{{h $link['href'] }}" class="{{h $link['class'] }} button-link" title="{{h $link['label'] }}">{{h $link['label'] }}</a></p>
</section>
