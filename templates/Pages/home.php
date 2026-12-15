<?php
/**
 * Home page of the demo.
 *
 * @var \App\View\AppView $this
 */
$this->assign('title', __('Home'));
?>
<div class="pages home content">
    <h2><?= __("Santa's Workshop") ?></h2>
    <p>
        <?= __('A gift wishlist and Secret Santa demo, built on CakePHP 6 for the CakeDC Advent 2026 series.') ?>
    </p>
    <h4><?= __('Where to go') ?></h4>
    <ul>
        <li>
            <?= $this->Html->link(__('Wishlists'), ['_name' => 'wishlists:index']) ?>:
            <?= __('every elf has one. Open a wishlist to add, reserve and release gifts.') ?>
        </li>
        <li>
            <?= $this->Html->link(__('Gifts API'), '/api/gifts.json') ?>:
            <?= __('the same gifts as JSON.') ?>
        </li>
        <li>
            <?= $this->Html->link(__('Gift exchanges'), ['_name' => 'admin:exchanges:index']) ?>:
            <?= __('the back office list.') ?>
        </li>
        <li>
            <?= $this->Html->link(__('Gift ideas'), ['_name' => 'santa:ideas']) ?>:
            <?= __('ideas from the gift service, within the Secret Santa budget.') ?>
        </li>
    </ul>
    <p>
        <?= __('Every route on this page comes from an attribute on a controller.') ?>
        <?= __('Run {0} to see them all.', '<code>bin/cake routes</code>') ?>
    </p>
</div>
