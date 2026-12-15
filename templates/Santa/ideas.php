<?php
/**
 * @var \App\View\AppView $this
 * @var list<\App\Service\GiftIdea> $ideas
 * @var bool $available
 * @var int $limit
 */

use function Cake\View\html;

$this->assign('title', __('Gift ideas'));
?>
<h1><?= __('Gift ideas up to {0}', $this->Number->currency($limit / 100, 'EUR')) ?></h1>

<?php if (!$available) : ?>
    <p class="message warning"><?= __('The idea service does not answer. Try again later.') ?></p>
<?php elseif ($ideas === []) : ?>
    <p><?= __('No idea fits the budget.') ?></p>
<?php else : ?>
    <ul>
        <?php foreach ($ideas as $idea) : ?>
            <li>
                <?php // The title is trusted markup: the text inside is escaped here, the <strong> tag is ours. ?>
                <?= $this->Html->link(html('<strong>' . h($idea->title) . '</strong>'), $idea->url) ?>
                <?= $this->Number->currency($idea->priceCents / 100, 'EUR') ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
