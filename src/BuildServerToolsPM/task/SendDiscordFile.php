<?php

namespace BuildServerToolsPM\task;

use BuildServerToolsPM\cmd\Functions;
use pocketmine\scheduler\AsyncTask;

class SendDiscordFile extends AsyncTask
{

    /** @var string */
    private string $webhook;
    /** @var string */
    private string $curlopts;
    /** @var string */
    private string $file_path;

    /**
     * @param string $webhook
     * @param string $curlopts
     * @param string $file_path
     */
    public function __construct(string $webhook, string $curlopts, string $file_path) {
        $this->webhook = $webhook;
        $this->curlopts = $curlopts;
        $this->file_path = $file_path;
    }

    public function onRun() : void {
        $curl = curl_init();
        $curlopts = unserialize($this->curlopts);
        $curlopts["file"] = curl_file_create($this->file_path, "text/plain");

        curl_setopt($curl, CURLOPT_URL, $this->webhook);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array('Content-Type: multipart/form-data; charset=utf-8'));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $curlopts);

        $response = curl_exec($curl);
        $curlerror = curl_error($curl);
        $responsejson = json_decode($response, true);
        $success = false;
        $error = '';
        if ($curlerror != "") {
            $error = "Unkown error occured, sorry xD";
        } elseif (curl_getinfo($curl, CURLINFO_HTTP_CODE) != 200) {
            $error = $responsejson;
        } elseif (curl_getinfo($curl, CURLINFO_HTTP_CODE) == 200 or $response === "") {
            $success = true;
        }
        $result = ["Response" => $response, "Error" => $error, "success" => $success];
        $this->setResult($result);
    }

    public function onCompletion() : void {
        Functions::backFromDiscord($this->getResult());
    }
}