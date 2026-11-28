<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\CookingRecipe;
use PHPUnit\Framework\TestCase;

final class CookingRecipeTest extends TestCase
{
    public function testRecipeValuesAreNormalized(): void
    {
        $recipe = (new CookingRecipe())
            ->setRecipeName('  Pasta  ')
            ->setIngredients([
                '  Salt  ',
                ' Milk ',
                null,
            ])
            ->setCookingProcess('  Mix everything.  ');

        self::assertSame(
            'Pasta',
            $recipe->getRecipeName()
        );

        self::assertSame(
            ['Salt', 'Milk', ''],
            $recipe->getIngredients()
        );

        self::assertSame(
            'Mix everything.',
            $recipe->getCookingProcess()
        );
    }
}
