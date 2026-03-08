#!/bin/sh

wget -q -O VirionScript.php https://gist.githubusercontent.com/Infernus101/fc0308d1d810ba7e99863d9e82eb7fb9/raw/87c98118574ec4b427a8497146c341c1bc8a9522/virion
chmod +x VirionScript.php

wget -q -O CompileVirionScript.php https://gist.githubusercontent.com/Infernus101/17f38c35575ac78c6b1f41615bbdd19b/raw/c3f5d777c0cf3fc7ba01946fe29aeee68c432df2/virion_compile
chmod +x CompileVirionScript.php

PHAR_NAME="BuildServerTools-PM.phar"

downloadZipAndVirionize()
{
  VIRION_ZIP_DOWNLOAD_LINK=$1
  PATH_TO_VIRION_YML_IN_ZIP=$2
  wget -q -O master.zip "$VIRION_ZIP_DOWNLOAD_LINK"
  unzip -qq master.zip
  libs/bin/php7/bin/php -dphar.readonly=0 CompileVirionScript.php virion.phar "${PWD}"/"$PATH_TO_VIRION_YML_IN_ZIP"
  libs/bin/php7/bin/php -dphar.readonly=0 VirionScript.php virion.phar "$PHAR_NAME"
  rm -f virion.phar
}

downloadZipAndVirionize https://github.com/poggit/libasynql/archive/ebe477c21cf4914b0dd5d0f43880a726a8cfc471.zip "libasynql-ebe477c21cf4914b0dd5d0f43880a726a8cfc471/libasynql"
downloadZipAndVirionize https://github.com/Infernus101/FormAPI/archive/refs/heads/master.zip "FormAPI-master"
