Elevator
====

Convenient travel by elevator

# Japanese

## コンフィグ（config.yml）

- `perm-to-use` … 使用に必要な権限。`true`＝全員 / `op`＝OPのみ（既定 `true`）
- `world` … 使用できるワールド（カンマ区切り / `*` で全ワールド。既定 `*`）
- `show-message` … 移動したときにチャットへ出すか（既定 `true`）
- `distance-maximum` … 移動できる最大ブロック数（既定 `30`）
- `elevator-block` … 土台のブロック名（既定 `iron_block` / 旧数値ID `42` も可）
- `elevator-plate` … 上に置く感圧板（既定 `heavy_weighted_pressure_plate` / 旧数値ID `148` も可）

## 使い方

鉄ブロックの上に重量感圧板を置いたものを、高さをずらして2つ以上設置します

その上でジャンプをすると上へ、スニークをすると下へテレポートします

30ブロックまでテレポート可能です（`distance-maximum` で変更可）

![elevator](https://user-images.githubusercontent.com/49682119/63075344-567e4600-bf6c-11e9-9a71-822f86ceab87.png)

# English

## config (config.yml)

- `perm-to-use` … who can use it. `true` = everyone / `op` = operators only (default `true`)
- `world` … enabled worlds, comma separated, `*` for all (default `*`)
- `show-message` … send a chat message on travel (default `true`)
- `distance-maximum` … max blocks per trip (default `30`)
- `elevator-block` … base block name (default `iron_block`, legacy id `42` also accepted)
- `elevator-plate` … pressure plate on top (default `heavy_weighted_pressure_plate`, legacy id `148` also accepted)

## How to use

Place two or more heavy weighted pressure plates on iron blocks at different heights.

If you jump on it, it will teleport up, if you sneak it will teleport down

Teleport up to 30 blocks (configurable with `distance-maximum`)

![elevator](https://user-images.githubusercontent.com/49682119/63075344-567e4600-bf6c-11e9-9a71-822f86ceab87.png)

# Download

[here](https://github.com/Ree-jp/elevator/releases/download/1.2.0/Elevator.v1.2.0.phar)

# Author

[Ree-jp](https://github.com/Ree-jp)
