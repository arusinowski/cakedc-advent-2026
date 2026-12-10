<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Exchange> $exchanges
 */
$this->assign('title', __('Gift exchanges'));
?>
<div class="exchanges index content">
    <p><?= $this->Html->link(__('All wishlists'), ['_name' => 'wishlists:index']) ?></p>
    <h3><?= __('Gift exchanges') ?></h3>
    <table>
        <thead>
            <tr>
                <th><?= __('Exchange') ?></th>
                <th><?= __('Budget') ?></th>
                <th><?= __('Draw date') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($exchanges as $exchange) : ?>
            <tr>
                <td><?= h($exchange->name) ?></td>
                <td><?= $this->Number->currency($exchange->budget_cents / 100, 'EUR') ?></td>
                <td><?= h($exchange->draw_date->format('Y-m-d')) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
