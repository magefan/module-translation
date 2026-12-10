<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */
declare(strict_types=1);

namespace Magefan\Translation\Model\Config\Backend;

use Magefan\Translation\Model\Config;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Driver\File as FileDriver;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\MediaStorage\Model\File\UploaderFactory;
use Magento\Config\Model\Config\Backend\File\RequestData\RequestDataInterface;
use Magento\Framework\App\RequestInterface;

class File extends \Magento\Config\Model\Config\Backend\File
{
    /**
     * @var WriterInterface
     */
    private $configWriter;

    /**
     * @var EncryptorInterface
     */
    private $encryptor;

    /**
     * @var FileDriver
     */
    private $fileDriver;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * Initialize dependencies.
     *
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param UploaderFactory $uploaderFactory
     * @param RequestDataInterface $requestData
     * @param Filesystem $filesystem
     * @param WriterInterface $configWriter
     * @param EncryptorInterface $encryptor
     * @param RequestInterface $request
     * @param FileDriver $fileDriver
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context              $context,
        Registry             $registry,
        ScopeConfigInterface $config,
        TypeListInterface    $cacheTypeList,
        UploaderFactory      $uploaderFactory,
        RequestDataInterface $requestData,
        Filesystem           $filesystem,
        WriterInterface      $configWriter,
        EncryptorInterface   $encryptor,
        RequestInterface $request,
        FileDriver           $fileDriver,
        ?AbstractResource     $resource = null,
        ?AbstractDb           $resourceCollection = null,
        array                $data = []
    ) {
        $this->configWriter = $configWriter;
        $this->fileDriver = $fileDriver;
        $this->encryptor = $encryptor;
        $this->request = $request;
        parent::__construct(
            $context,
            $registry,
            $config,
            $cacheTypeList,
            $uploaderFactory,
            $requestData,
            $filesystem,
            $resource,
            $resourceCollection,
            $data
        );
    }

    /**
     * Before save.
     *
     * @return void
     */
    public function beforeSave()
    {
        try {
            $values = $this->getValue();

            if (is_array($values) && !empty($values['delete'])) {
                $this->configWriter->delete(
                    Config::XML_PATH_GOOGLE_V3_CONFIG_FILE_NAME,
                    $this->getScope(),
                    $this->getScopeId()
                );
                $this->configWriter->save(
                    Config::XML_PATH_GOOGLE_V3_AUTH_DATA,
                    null,
                    $this->getScope(),
                    $this->getScopeId()
                );
                return;
            }

            /*
             * Take the file only from $_FILES (never from the POSTed value, which is user-controlled)
             * and make sure it is a real HTTP upload. Otherwise any local file path could be read.
             */
            $tmpName = (string)$this->_requestData->getTmpName($this->getPath());
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            if (!$tmpName || !is_uploaded_file($tmpName)) {
                // No new file uploaded - keep the existing auth data
                return;
            }

            $jsonContent = (string)$this->fileDriver->fileGetContents($tmpName);
            $decoded = json_decode($jsonContent, true);
            if (!is_array($decoded)) {
                // Not a JSON key file (e.g. the placeholder file set by ConfigFile frontend model) - keep existing data
                return;
            }

            $this->configWriter->save(
                Config::XML_PATH_GOOGLE_V3_AUTH_DATA,
                $this->encryptor->encrypt($jsonContent),
                $this->getScope(),
                $this->getScopeId()
            );
        } catch (\Exception $e) {
            $this->_logger->error('Magefan Translation: ' . $e->getMessage());
        }
    }
}
