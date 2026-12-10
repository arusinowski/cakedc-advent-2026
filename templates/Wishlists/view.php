<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Wishlist $wishlist
 * @var \App\Model\Entity\Gift $gift
 * @var array<int, string> $elves
 */
$this->assign('title', h($wishlist->title));
?>
<div class="wishlists view content">
    <p><?= $this->Html->link(__('All wishlists'), ['_name' => 'wishlists:index']) ?></p>
    <h3><?= h($wishlist->title) ?></h3>
    <table>
        <thead>
            <tr>
                <th><?= __('Gift') ?></th>
                <th><?= __('Price') ?></th>
                <th><?= __('Reservation') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($wishlist->gifts as $item) : ?>
            <tr>
                <td><?= $item->url ? $this->Html->link($item->title, $item->url) : h($item->title) ?></td>
                <td><?= $this->Number->currency($item->price_cents / 100, 'EUR') ?></td>
                <td>
                    <?php if ($item->reserved_by === null) : ?>
                        <?= $this->Form->create(null, ['url' => ['_name' => 'gifts:reserve', 'id' => $item->id]]) ?>
                        <?= $this->Form->control('user_id', [
                            'label' => __('Reserve as'),
                            'options' => $elves,
                            'id' => 'reserve-as-' . $item->id,
                        ]) ?>
                        <?= $this->Form->button(__('Reserve')) ?>
                        <?= $this->Form->end() ?>
                    <?php else : ?>
                        <?= h(__('Reserved by {0}.', $elves[$item->reserved_by] ?? __('an elf'))) ?>
                        <?= $this->Form->postLink(
                            __('Release'),
                            ['_name' => 'gifts:release', 'id' => $item->id],
                            ['method' => 'delete'],
                        ) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h4><?= __('Add a gift') ?></h4>
    <?= $this->Form->create($gift, ['url' => ['_name' => 'wishlists:addGift', 'id' => $wishlist->id]]) ?>
    <?= $this->Form->control('title') ?>
    <?= $this->Form->control('url', ['label' => __('Link'), 'type' => 'url']) ?>
    <?= $this->Form->control('price_cents', ['label' => __('Price in cents'), 'min' => 0]) ?>
    <?= $this->Form->button(__('Add gift')) ?>
    <?= $this->Form->end() ?>
</div>
