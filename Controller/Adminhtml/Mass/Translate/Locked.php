<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\Translation\Controller\Adminhtml\Mass\Translate;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;

class Locked extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Backend::admin';

    /**
     * Show the upgrade plan notice and go back.
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $url = 'https://magefan.com/magento-2-translation-extension/pricing';
        $params = '?utm_source=admin&utm_medium=auto-translate&utm_campaign=mass-action';

        $this->messageManager->addNotice(
            __(
                'This option is available in Magefan Translation Extra plan only.
                       Please <a href="%1" target="_blank">upgrade plan</a> to use this feature.',
                $url . $params
            )
        );

        $resultRedirect = $this->resultRedirectFactory->create();
        return $resultRedirect->setUrl($this->_redirect->getRefererUrl());
    }
}
