<?php

declare(strict_types=1);

namespace BuildServerToolsPM\generator\skyblock\populator;

use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\generator\object\OakTree;
use pocketmine\world\generator\populator\Populator;

class Island implements Populator {

	public function populate(ChunkManager $world, int $chunkX, int $chunkZ, Random $random): void {
		$center = new Vector3(256, 68, 256);

		for($x = -1; $x <= 1; $x++) {
			/** @phpstan-var float $x */
			for($y = -1; $y <= 1; $y++) {
				/** @phpstan-var float $y */
				for($z = -1; $z <= 1; $z++) {
					/** @phpstan-var float $z */

					// center
					$centerVec = $center->add($x, $y, $z);
					if($centerVec->getFloorY() == 69) {
						/** @phpstan-ignore-next-line */
						$world->setBlockAt($centerVec->getFloorX(), $centerVec->getFloorY(), $centerVec->getFloorZ(), VanillaBlocks::GRASS());
					} else {
						/** @phpstan-ignore-next-line */
						$world->setBlockAt($centerVec->getFloorX(), $centerVec->getFloorY(), $centerVec->getFloorZ(), VanillaBlocks::DIRT());
					}

					// left
					$leftVec = $center->add(3, 0, 0)->add($x, $y, $z);
					if($leftVec->getFloorY() == 69) {
						/** @phpstan-ignore-next-line */
						$world->setBlockAt($leftVec->getFloorX(), $leftVec->getFloorY(), $leftVec->getFloorZ(), VanillaBlocks::GRASS());
					} else {
						/** @phpstan-ignore-next-line */
						$world->setBlockAt($leftVec->getFloorX(), $leftVec->getFloorY(), $leftVec->getFloorZ(), VanillaBlocks::DIRT());
					}

					// down
					$downVec = $center->subtract(0, 0, 3)->add($x, $y, $z);
					if($leftVec->getFloorY() == 69) {
						/** @phpstan-ignore-next-line */
						$world->setBlockAt($downVec->getFloorX(), $downVec->getFloorY(), $downVec->getFloorZ(), VanillaBlocks::GRASS());
					} else {
						/** @phpstan-ignore-next-line */
						$world->setBlockAt($downVec->getFloorX(), $downVec->getFloorY(), $downVec->getFloorZ(), VanillaBlocks::DIRT());
					}
				}
			}
		}

//		// chest
//		$chestVec = $center->add(0, 2, -4);
//		/** @phpstan-ignore-next-line */
//		$world->setBlockAt($chestVec->getFloorX(), $chestVec->getFloorY(), $chestVec->getFloorZ(), VanillaBlocks::CHEST());

		// tree
		$treeVec = $center->add(4, 2, 1);
		$tree = new OakTree;

		/** @phpstan-ignore-next-line */
		$tree->getBlockTransaction($world, $treeVec->getFloorX(), $treeVec->getFloorY(), $treeVec->getFloorZ(), $random)->apply();

		// bedrock
		/** @phpstan-ignore-next-line */
		$world->setBlockAt($center->getFloorX(), $center->getFloorY(), $center->getFloorZ(), VanillaBlocks::BEDROCK());
	}
}