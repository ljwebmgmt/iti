<?php
include('Net/SFTP.php');
class sftpData{
    private $config;
    private $connect = NULL;
    private $resource = NULL;

    public function __construct($config)
    {
        $this->config = $config;
        $this->resource = new Net_SFTP($this->config['host'], $this->config['port']);
        if(!$this->resource->login($this->config['username'], $this->config['password']))
            throw new Exception('Could not establish connection to the SFTP server');
    }

    public function downloadSftp($remote, $local)
    {
        if($this->resource == null)
            return false;
        $dir = dirname($remote);
        $this->resource->chdir($dir);
        if($this->resource->pwd() == $dir)
            $this->resource->get(basename($remote), $local);
    }

    public function uploadSftp($local,$remote)
    {
        if($this->resource == null)
            return false;
        $dir = dirname($remote);
        $is_dir = $this->sftp_is_dir($dir);
        if(!$is_dir)
            $this->sftp_mkdir($dir);
        $this->resource->chdir($dir);
        $this->resource->put(basename($local),$local,NET_SFTP_LOCAL_FILE);
    }

    public function sftp_mkdir($dir)
    {
        if($this->resource == null)
            return false;
        $this->resource->mkdir($dir,0777,true);
    }

    public function sftp_is_dir($dir){
        if($this->resource == null)
            return false;
        return $this->resource->chdir($dir) === true;
    }
}