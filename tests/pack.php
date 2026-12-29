<?php
// 打包安裝檔，檔名取自 xoops_version.php 的版本號。在專案根目錄執行：php tests/pack.php
if (!preg_match("/'version' => '([\d.]+)'/", file_get_contents('rokigrades/xoops_version.php'), $v)) { exit("version not found\n"); }
$z = new ZipArchive(); $z->open("rokigrades-$v[1].zip", ZipArchive::CREATE | ZipArchive::OVERWRITE); $n = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator('rokigrades', FilesystemIterator::SKIP_DOTS)) as $f) { $z->addFile($f->getPathname(), str_replace('\\', '/', $f->getPathname())); $n++; }
$z->close(); echo "rokigrades-$v[1].zip $n files\n";
