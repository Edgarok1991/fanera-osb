<?php
$id = $_REQUEST['dimensions_id'];

$v[1] = '
<div id="sawed-variant">
    <div>
                <div class="sawed-variant-container" data-value="sqr1x2">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/974/1x2.png"></div>
                <div class="sawed-variant-name">1 × 2</div>
            </div>
                        <div class="sawed-variant-container" data-value="sqr2x2">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/548/2x2.png"></div>
                <div class="sawed-variant-name">2 × 2</div>
            </div>
                        <div class="sawed-variant-container selected" data-value="sqr3x3">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/4d4/3x3.png"></div>
                <div class="sawed-variant-name">3 × 3</div>
            </div>
                        <div class="sawed-variant-container" data-value="sqr4x4">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/a5b/4x4.png"></div>
                <div class="sawed-variant-name">4 × 4</div>
            </div>
            </div><div>            <div class="sawed-variant-container" data-value="sqr5x5">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/977/5x5.png"></div>
                <div class="sawed-variant-name">5 × 5</div>
            </div>
                        <div class="sawed-variant-container" data-value="sqr6x6">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/c46/eilvwkyoz7y61f7pic4fz8prje2o6lam/6x6.png"></div>
                <div class="sawed-variant-name">6 × 6</div>
            </div>
                </div>
</div>
';
$v[2]='
<div id="sawed-variant">
    <div>
                <div class="sawed-variant-container selected" data-value="rect1x2">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/fdf/rect_1x2.png"></div>
                <div class="sawed-variant-name">1 × 2</div>
            </div>
                        <div class="sawed-variant-container" data-value="rect2x1">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/3c9/rect_2x1.png"></div>
                <div class="sawed-variant-name">2 × 1</div>
            </div>
                        <div class="sawed-variant-container" data-value="rect2x2">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/ed6/rect_2x2.png"></div>
                <div class="sawed-variant-name">2 × 2</div>
            </div>
                        <div class="sawed-variant-container" data-value="rect4x2">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/3f7/rect_4x2.png"></div>
                <div class="sawed-variant-name">4 × 2</div>
            </div>
            </div><div>            <div class="sawed-variant-container" data-value="rect6x3">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/de4/rect_6x3.png"></div>
                <div class="sawed-variant-name">6 × 3</div>
            </div>
                        <div class="sawed-variant-container" data-value="rect8x4">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/b9d/rect_8x4.png"></div>
                <div class="sawed-variant-name">8 × 4</div>
            </div>
                </div>
</div>';

$v[3] ='
<div id="sawed-variant">
    <div>
                <div class="sawed-variant-container selected" data-value="rect1x2">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/fdf/rect_1x2.png"></div>
                <div class="sawed-variant-name">1 × 2</div>
            </div>
                        <div class="sawed-variant-container" data-value="rect2x1">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/3c9/rect_2x1.png"></div>
                <div class="sawed-variant-name">2 × 1</div>
            </div>
                        <div class="sawed-variant-container" data-value="rect2x2">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/ed6/rect_2x2.png"></div>
                <div class="sawed-variant-name">2 × 2</div>
            </div>
                        <div class="sawed-variant-container" data-value="rect4x2">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/3f7/rect_4x2.png"></div>
                <div class="sawed-variant-name">4 × 2</div>
            </div>
            </div><div>            <div class="sawed-variant-container" data-value="rect6x3">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/de4/rect_6x3.png"></div>
                <div class="sawed-variant-name">6 × 3</div>
            </div>
                        <div class="sawed-variant-container" data-value="rect8x4">
                <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/b9d/rect_8x4.png"></div>
                <div class="sawed-variant-name">8 × 4</div>
            </div>
                </div>
</div>
';
$v[4]='<div id="sawed-variant">
<div>
            <div class="sawed-variant-container selected" data-value="rect1x2">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/fdf/rect_1x2.png"></div>
            <div class="sawed-variant-name">1 × 2</div>
        </div>
                    <div class="sawed-variant-container" data-value="rect2x1">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/3c9/rect_2x1.png"></div>
            <div class="sawed-variant-name">2 × 1</div>
        </div>
                    <div class="sawed-variant-container" data-value="rect2x2">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/ed6/rect_2x2.png"></div>
            <div class="sawed-variant-name">2 × 2</div>
        </div>
                    <div class="sawed-variant-container" data-value="rect4x2">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/3f7/rect_4x2.png"></div>
            <div class="sawed-variant-name">4 × 2</div>
        </div>
        </div><div>            <div class="sawed-variant-container" data-value="rect6x3">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/de4/rect_6x3.png"></div>
            <div class="sawed-variant-name">6 × 3</div>
        </div>
                    <div class="sawed-variant-container" data-value="rect8x4">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/b9d/rect_8x4.png"></div>
            <div class="sawed-variant-name">8 × 4</div>
        </div>
            </div>
</div>';
$v[5]='<div id="sawed-variant">
<div>
            <div class="sawed-variant-container selected" data-value="rect1x2">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/fdf/rect_1x2.png"></div>
            <div class="sawed-variant-name">1 × 2</div>
        </div>
                    <div class="sawed-variant-container" data-value="rect2x1">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/3c9/rect_2x1.png"></div>
            <div class="sawed-variant-name">2 × 1</div>
        </div>
                    <div class="sawed-variant-container" data-value="rect2x2">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/ed6/rect_2x2.png"></div>
            <div class="sawed-variant-name">2 × 2</div>
        </div>
                    <div class="sawed-variant-container" data-value="rect4x2">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/3f7/rect_4x2.png"></div>
            <div class="sawed-variant-name">4 × 2</div>
        </div>
        </div><div>            <div class="sawed-variant-container" data-value="rect6x3">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/de4/rect_6x3.png"></div>
            <div class="sawed-variant-name">6 × 3</div>
        </div>
                    <div class="sawed-variant-container" data-value="rect8x4">
            <div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/b9d/rect_8x4.png"></div>
            <div class="sawed-variant-name">8 × 4</div>
        </div>
            </div>
</div>';
echo($v[$id]);
?>