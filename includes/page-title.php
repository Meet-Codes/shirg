<?php
declare(strict_types=1);

function renderPageTitle(string $title, string $bgImage = ''): void
{
    $classes = 'page-title' . ($bgImage !== '' ? ' page-title--with-bg' : '');
    $style = $bgImage !== '' ? ' style="background-image: url(\'' . e($bgImage) . '\');"' : '';
    ?>
    <section class="<?= $classes ?>"<?= $style ?>>
      <div class="container">
        <div class="row">
          <div class="col col-xs-12">
            <h1><?= e($title) ?></h1>
          </div>
        </div>
      </div>
    </section>
    <?php
}
