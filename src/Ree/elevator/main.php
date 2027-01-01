<?php

declare(strict_types=1);

namespace Ree\elevator;

use pocketmine\block\VanillaBlocks;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJumpEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerToggleSneakEvent;
use pocketmine\item\StringToItemParser;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\TextFormat;
use pocketmine\world\World;

/**
 * 鉄ブロックの上に重量感圧板を置いた「エレベーター」で上下移動するプラグイン。
 * ジャンプで上へ、スニークで下へ（最大 distance-maximum ブロックまで）。
 */
class main extends PluginBase implements Listener{

	private int $elevatorBlockTypeId = 0;
	private int $elevatorPlateTypeId = 0;
	private int $distanceMaximum = 15;
	private bool $everyone = true;
	private bool $showMessage = true;

	/** @var string[] */
	private array $worlds = ["*"];

	/** @var array<string, bool> スニーク連打で連続移動しないためのフラグ */
	private array $sneak = [];

	/** @var array<string, string> ポップアップの出しすぎ防止（最後に表示した位置+状態） */
	private array $lastHint = [];

	public function onEnable() : void{
		$this->saveDefaultConfig();
		$config = $this->getConfig();

		$elevatorBlock = $this->resolveBlock((string) $config->get("elevator-block", "iron_block"));
		$elevatorPlate = $this->resolveBlock((string) $config->get("elevator-plate", "heavy_weighted_pressure_plate"));
		if($elevatorBlock === null || $elevatorPlate === null){
			$this->getLogger()->error("elevator-block / elevator-plate のブロックが解決できません。config.yml を確認してください。");
			$this->getServer()->getPluginManager()->disablePlugin($this);
			return;
		}
		$this->elevatorBlockTypeId = $elevatorBlock;
		$this->elevatorPlateTypeId = $elevatorPlate;
		$this->distanceMaximum = max(2, (int) $config->get("distance-maximum", 15));

		$perm = $config->get("perm-to-use", true);
		$this->everyone = !($perm === false || (is_string($perm) && in_array(strtolower($perm), ["op", "false"], true)));
		$this->showMessage = (bool) $config->get("show-message", true);

		$worlds = array_values(array_filter(
			array_map(static fn(string $v) : string => trim($v), explode(",", (string) $config->get("world", "*"))),
			static fn(string $v) : bool => $v !== ""
		));
		$this->worlds = $worlds === [] ? ["*"] : $worlds;

		$this->getServer()->getPluginManager()->registerEvents($this, $this);
		$this->getLogger()->info("エレベーターを有効にしました（土台=" . $this->elevatorBlockTypeId . " / 感圧板=" . $this->elevatorPlateTypeId . " / 最大 " . $this->distanceMaximum . " ブロック）");
	}

	public function onJump(PlayerJumpEvent $ev) : void{
		$player = $ev->getPlayer();
		if(!$this->canUse($player)){
			return;
		}
		$world = $player->getWorld();
		$pos = $player->getPosition();
		$x = $pos->getFloorX();
		$y = $pos->getFloorY();
		$z = $pos->getFloorZ();
		if(!$this->isElevator($world, $x, $y, $z)){
			return;
		}
		$target = $this->findTarget($world, $x, $y, $z, 1);
		if($target === null){
			return;
		}
		$this->teleport($player, $x, $target, $z);
		if($this->showMessage){
			$player->sendMessage(TextFormat::GREEN . "エレベーター: " . TextFormat::GOLD . ($target - $y) . " ブロック上昇しました");
		}
	}

	public function onSneak(PlayerToggleSneakEvent $ev) : void{
		$player = $ev->getPlayer();
		$name = $player->getName();

		if(!$ev->isSneaking()){
			// 立ったら次のスニークでまた乗れるようにする
			$this->sneak[$name] = true;
			return;
		}
		if(!$this->canUse($player) || !($this->sneak[$name] ?? true)){
			return;
		}
		$world = $player->getWorld();
		$pos = $player->getPosition();
		$x = $pos->getFloorX();
		$y = $pos->getFloorY();
		$z = $pos->getFloorZ();
		if(!$this->isElevator($world, $x, $y, $z)){
			return;
		}
		$target = $this->findTarget($world, $x, $y, $z, -1);
		if($target === null){
			return;
		}
		$this->teleport($player, $x, $target, $z);
		$this->sneak[$name] = false;
		if($this->showMessage){
			$player->sendMessage(TextFormat::GREEN . "エレベーター: " . TextFormat::GOLD . ($y - $target) . " ブロック下降しました");
		}
	}

	public function onMove(PlayerMoveEvent $ev) : void{
		$from = $ev->getFrom();
		$to = $ev->getTo();
		if(
			$from->getFloorX() === $to->getFloorX() &&
			$from->getFloorY() === $to->getFloorY() &&
			$from->getFloorZ() === $to->getFloorZ()
		){
			return;
		}

		$player = $ev->getPlayer();
		$name = $player->getName();
		$world = $player->getWorld();
		$x = $to->getFloorX();
		$y = $to->getFloorY();
		$z = $to->getFloorZ();

		if(!$this->canUse($player) || !$this->isElevator($world, $x, $y, $z)){
			$this->lastHint[$name] = "";
			return;
		}

		$status = ($this->findTarget($world, $x, $y, $z, 1) !== null ? 1 : 0) | ($this->findTarget($world, $x, $y, $z, -1) !== null ? 2 : 0);
		if($status === 0){
			$this->lastHint[$name] = "";
			return;
		}
		$key = $x . ":" . $y . ":" . $z . ":" . $status;
		if(($this->lastHint[$name] ?? "") === $key){
			return;
		}
		$this->lastHint[$name] = $key;
		$label = match($status){
			1 => "UP",
			2 => "DOWN",
			default => "UP & DOWN"
		};
		$player->sendPopup(TextFormat::GREEN . "Elevator: " . TextFormat::GOLD . $label);
	}

	public function onQuit(PlayerQuitEvent $ev) : void{
		$name = $ev->getPlayer()->getName();
		unset($this->sneak[$name], $this->lastHint[$name]);
	}

	/**
	 * その座標がエレベーター（感圧板＋土台ブロック）かどうか。
	 */
	private function isElevator(World $world, int $x, int $y, int $z) : bool{
		if($y < World::Y_MIN + 1 || $y > World::Y_MAX - 1){
			return false;
		}
		if($world->getBlockAt($x, $y, $z)->getTypeId() !== $this->elevatorPlateTypeId){
			return false;
		}
		return $world->getBlockAt($x, $y - 1, $z)->getTypeId() === $this->elevatorBlockTypeId;
	}

	/**
	 * 上下どちらかの最も近いエレベーターの y を返す。無ければ null。
	 * @param int $direction 1=上 / -1=下
	 */
	private function findTarget(World $world, int $x, int $y, int $z, int $direction) : ?int{
		for($i = 2; $i <= $this->distanceMaximum; $i++){
			$targetY = $y + ($i * $direction);
			if($targetY < World::Y_MIN || $targetY > World::Y_MAX){
				break;
			}
			if($this->isElevator($world, $x, $targetY, $z)){
				return $targetY;
			}
		}
		return null;
	}

	private function teleport(Player $player, int $x, int $y, int $z) : void{
		$location = $player->getLocation();
		$player->teleport(new Vector3($x + 0.5, (float) $y, $z + 0.5), $location->getYaw(), $location->getPitch());
	}

	private function canUse(Player $player) : bool{
		if(!$this->everyone && !$this->getServer()->isOp($player->getName())){
			return false;
		}
		if(in_array("*", $this->worlds, true)){
			return true;
		}
		$folder = $player->getWorld()->getFolderName();
		foreach($this->worlds as $world){
			if(strcasecmp($world, $folder) === 0){
				return true;
			}
		}
		return false;
	}

	/**
	 * 設定値をブロックの typeId に解決する。旧版の数値ID（42=鉄 / 148=重量感圧板）も受け付ける。
	 */
	private function resolveBlock(string $value) : ?int{
		$value = strtolower(trim($value));
		$legacy = [
			"42" => VanillaBlocks::IRON(),
			"41" => VanillaBlocks::GOLD(),
			"57" => VanillaBlocks::DIAMOND(),
			"133" => VanillaBlocks::EMERALD(),
			"147" => VanillaBlocks::WEIGHTED_PRESSURE_PLATE_LIGHT(),
			"148" => VanillaBlocks::WEIGHTED_PRESSURE_PLATE_HEAVY(),
		];
		if(isset($legacy[$value])){
			return $legacy[$value]->getTypeId();
		}
		$item = StringToItemParser::getInstance()->parse($value);
		if($item === null){
			return null;
		}
		$block = $item->getBlock();
		if($block->getTypeId() === VanillaBlocks::AIR()->getTypeId()){
			return null;
		}
		return $block->getTypeId();
	}
}
