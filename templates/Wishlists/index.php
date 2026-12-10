<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Wishlist> $wishlists
 */
$this->assign('title', __('Wishlists'));
?>
<div class="wishlists index content">
    <h3><?= __('Wishlists') ?></h3>
    <table>
        <thead>
            <tr>
                <th><?= __('Wishlist') ?></th>
                <th><?= __('Elf') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($wishlists as $wishlist) : ?>
            <tr>
                <td><?= $this->Html->link($wishlist->title, ['_name' => 'wishlists:view', 'id' => $wishlist->id]) ?></td>
                <td><?= h($wishlist->user->name) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p>
        <?= $this->Html->link(__('Gift exchanges (back office)'), ['_name' => 'admin:exchanges:index']) ?>
    </p>
</div>
