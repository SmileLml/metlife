<?php
class zentaobizZAI extends zaiModel
{
    /**
     * 获取知识库在 ZAI 的 key。
     * Get key of knowledge base in ZAI.
     *
     * @access public
     * @param string|int $collection
     * @return string
     */
    public function getCollectionKey($collection)
    {
        if($collection === 'global')
        {
            return parent::getCollectionKey($collection);
        }

        $lib = $this->loadModel('ai')->getKnowledgeLibByID((int)$collection);
        return is_object($lib) ? $lib->externalID : '';
    }


    /**
     * 判断用户是否可以查看对象。
     * Check if user can view object.
     *
     * @access public
     * @param string     $objectType
     * @param int        $objectID
     * @param array|null $attrs
     * @return bool
     */
    public function canViewObject($objectType, $objectID, $attrs = null)
    {

        if($objectType === 'knowledge')
        {
            $knowledgeLibID = $attrs && isset($attrs['knowledgeLib']) ? $attrs['knowledgeLib'] : 0;
            if(empty($knowledgeLibID))
            {
                $knowledge = $this->loadModel('ai')->getKnowledgeItemByID($objectID);
                if(!$knowledge) return false;
                $knowledgeLibID = $knowledge->lib;
            }
            $knowledgeLib = $this->loadModel('ai')->getKnowledgeLibByID($knowledgeLibID);
            return $knowledgeLib ? $this->loadModel('ai')->checkKnowledgeLibPriv($knowledgeLib) : false;
        }

        if($objectType === 'plan')
        {
            $product = $attrs && isset($attrs['product']) ? $attrs['product'] : 0;
            if(empty($product))
            {
                $plan = $this->loadModel('productplan')->getByID($objectID);
                if(!$plan) return false;
                $product = $plan->product;
            }
            return strpos(',' . $this->app->user->view->products . ',', ",$product,") !== false;
        }

        if($objectType === 'release' || $objectType === 'ticket' || $objectType === 'issue')
        {
            $release = $this->loadModel($objectType)->getByID($objectID);
            if(!$release) return false;
            if($release->product && strpos(',' . $this->app->user->view->products . ',', ",$release->product,") !== false) return true;

            if($release->project)
            {
                $projectIDList = explode(',', $release->project);
                foreach($projectIDList as $projectID)
                {
                    if(strpos(',' . $this->app->user->view->projects . ',', ",$projectID,") === false) return false;
                }
                return true;
            }

            return false;
        }

        if($objectType === 'risk' || $objectType === 'opportunity')
        {
            $risk = $this->loadModel($objectType)->getByID($objectID);
            if(!$risk) return false;
            if($risk->project && strpos(',' . $this->app->user->view->projects . ',', ",$risk->product,") !== false) return true;
            return false;
        }

        return parent::canViewObject($objectType, $objectID, $attrs);
    }

    /**
     * Create a chat in ZAI.
     *
     * @param  string $title
     * @param  array|string $prompts
     * @param  array $settings
     * @param  array $customData
     * @param  array $references
     * @return array ['result' => 'success' | 'fail', 'data' => ['id' => 'chatID'], 'message' => 'error message']
     */
    public function createChat($title, $prompts, $settings = [], $customData = [], $references = [])
    {
        /* Prepare system prompt: */
        $systemPrompt = is_array($prompts) ? implode("\n\n", $prompts) : $prompts;
        if(!empty($settings['prompt'])) $systemPrompt .= "\n\n" . $settings['prompt'];
        $settings['prompt'] = $systemPrompt;

        if(empty($settings['prompt'])) unset($settings['prompt']);
        if(empty($settings['model']))  unset($settings['model']);

        $postData = ['title' => $title];
        if(!empty($settings))   $postData['settings'] = $settings;
        if(!empty($customData)) $postData['custom_data'] = $customData;
        if(!empty($references)) $postData['references'] = $references;

        $result = $this->callAPI('/v8/chat/conversations', 'POST', null, $postData);

        if($result['result'] != 'success' || empty($result['data']['id']))
        {
            return ['result' => 'failed', 'message' => $this->lang->zai->createChatFailed . (($this->app->config->debug && !empty($result['message'])) ? '(' . $result['message'] . ')' : '')];
        }

        return $result;
    }

    /**
     * Prepare messages for posting to a chat.
     *
     * @param  string|object|array $messages
     * @access public
     * @return array [userMessage => array, systemMessages => array<array>]
     */
    public function prepareMessages($messages)
    {
        $userMessage    = ['content' => '', 'role' => 'user', 'custom_data' => []];
        $systemMessages = [];

        if(!is_array($messages) || isset($messages['content'])) $messages = [$messages];
        foreach($messages as $message)
        {
            if(empty($message)) continue;
            if(is_string($message))
            {
                $userMessage['content'] .= "\n" . $message;
                continue;
            }

            if(is_object($message)) $message = (array)$message;
            if(empty($message['role']))         $message['role'] = 'user';
            if(!isset($message['custom_data'])) $message['custom_data'] = [];

            if($message['role'] === 'user')
            {
                $userMessage['content'] .= "\n" . $message['content'];
                if(!empty($message['custom_data'])) $userMessage['custom_data'] = array_merge($userMessage['custom_data'], $message['custom_data']);
                continue;
            }

            $systemMessages[] = $message;
        }

        return [$userMessage, $systemMessages];
    }

    /**
     * Prepare tools for posting to a chat.
     *
     * @param  array $tools
     * @access protected
     * @return array
     */
    protected function papareTools($tools)
    {
        $preparedTools = [];
        foreach($tools as $tool)
        {
            $preparedTools[] =
            [
                'type'     => 'function',
                'function' => ['name' => $tool['name'] ?? '', 'description' => $tool['description'], 'parameters' => $tool['parameters']]
            ];
        }
        return $preparedTools;
    }

    /**
     * Post a message to ZAI.
     *
     * @param  string                 $chatID
     * @param  string|object|array    $message
     * @param  array                  $tools
     * @param  callable|Collator|null $onSaveMessage
     * @param  callable|Collator|null $onCallTool
     * @param  string|null            $bgid
     * @return array ['result' => 'success' | 'fail', 'data' => array, 'message' => 'error message']
     */
    public function postMessage($chatID, $message, $tools = [], $onSaveMessage = null, $onCallTool = null, $bgid = null)
    {
        list($userMessage, $systemMessages) = $this->prepareMessages($message);
        $gid        = uniqid('zt-');
        $bgid       = $bgid ?? $gid;
        $customData = array_merge(['gid' => $gid, 'bgid' => $bgid], $userMessage['custom_data']);

        $postData        = ['content' => $userMessage['content'], 'stream' => false, 'custom_data' => $customData];
        $toolsDefinition = $this->papareTools($tools);
        if(!empty($toolsDefinition)) $postData['tools'] = $toolsDefinition;
        if(!empty($systemMessages))
        {
            foreach($systemMessages as $systemMessage)
            {
                if(!isset($systemMessage['custom_data'])) $systemMessage['custom_data'] = [];
                if(!isset($systemMessage['custom_data']['gid'])) $systemMessage['custom_data']['gid']   = uniqid('zt-');
                if(!isset($systemMessage['custom_data']['bgid'])) $systemMessage['custom_data']['bgid'] = $bgid;
            }
            $postData['messages'] = $systemMessages;
        }

        $savingMessage = ['content' => $userMessage['content'], 'role' => 'user', 'tools' => $toolsDefinition, 'gid' => $gid, 'bgid' => $bgid, 'refs' => empty($userMessage['custom_data']['refs']) ? [] : $userMessage['custom_data']['refs']];
        if($onSaveMessage) $savingMessage = $onSaveMessage($savingMessage);
        $finalMessages[] = $savingMessage;
        if(!empty($systemMessages))
        {
            foreach($systemMessages as $msg)
            {
                $savingMessage = ['content' => $msg['content'], 'role' => $msg['role'], 'gid' => $msg['custom_data']['gid'], 'bgid' => $bgid, 'refs' => $userMessage['custom_data']['refs']];
                if($onSaveMessage) $savingMessage = $onSaveMessage($savingMessage);
                $finalMessages[] = $savingMessage;
            }
        }

        $result = $this->callAPI("/v8/chat/conversations/$chatID/messages", 'POST', null,$postData);
        if($result['result'] != 'success' || empty($result['data']))
        {
            return ['result' => 'failed', 'message' => $this->lang->zai->postMessageFailed . (($this->app->config->debug && !empty($result['message'])) ? '(' . $result['message'] . ')' : ''), 'postData' => $postData];
        }

        $responseMsg   = $result['data'];
        $toolCalls     = $responseMsg['tool_calls'] ?? [];
        $savingMessage = [];

        $savingMessage['content']    = $responseMsg['content'] ?? '';
        $savingMessage['role']       = 'assistant';
        $savingMessage['tools']      = $tools;
        $savingMessage['bgid']       = $bgid;
        $savingMessage['tool_calls'] = $toolCalls;
        $savingMessage['id']         = $responseMsg['id'] ?? '';
        $savingMessage['usage']      = $responseMsg['usage'] ?? [];
        $savingMessage['model']      = $responseMsg['model'];

        if($onSaveMessage) $savingMessage = $onSaveMessage($savingMessage);
        $finalMessages[] = $savingMessage;

        if(!empty($toolCalls) && $onCallTool)
        {
            $toolCallMessages = [];
            foreach($toolCalls as $toolCall)
            {
                if(!empty($toolCall['function']['arguments']) && is_string($toolCall['function']['arguments'])) $toolCall['function']['arguments'] = json_decode($toolCall['function']['arguments'], true);

                $toolCallResult = $onCallTool($toolCall, ['mgid' => $gid, 'bgid' => $bgid, 'chatID' => $chatID, '$tools' => $tools]);
                if($toolCallResult === false) break;
                if(empty($toolCallResult)) continue;

                $toolCallMessage = ['role' => 'tool', 'content' => '', 'tool_call_id' => $toolCall['id'], 'name' => $toolCall['function']['name'], 'custom_data' => ['gid' => uniqid('zt-'), 'bgid' => $bgid]];
                if(is_string($toolCallResult))
                {
                    $toolCallMessage['content'] = $toolCallResult;
                }
                else
                {
                    $toolCallMessage = array_merge($toolCallMessage, $toolCallResult);
                }
                $toolCallMessages[] = $toolCallMessage;
            }

            if($toolCallMessages)
            {
                foreach($toolCallMessages as $msg)
                {
                    $savingMessage = ['content' => $msg['content'], 'role' => $msg['role'], 'gid' => $msg['custom_data']['gid'], 'bgid' => $bgid];
                    if($onSaveMessage) $savingMessage = $onSaveMessage($savingMessage);
                    $finalMessages[] = $savingMessage;
                }

                $result = $this->postMessage($chatID, $toolCallMessages, [], $onSaveMessage, $onCallTool, $bgid);
                if($result['result'] === 'success') $finalMessages = array_merge($finalMessages, $result['data']);
            }
        }

        return ['result' => 'success', 'data' => $finalMessages];
    }

    /**
     * Get a chat from ZAI.
     *
     * @param  string $chatID
     * @return array ['result' => 'success' | 'fail', 'data' => array, 'message' => 'error message']
     */
    public function getChat($chatID)
    {
        $result = $this->callAPI("/v8/chat/conversations/$chatID", 'GET');
        if($result['result'] != 'success' || empty($result['data']))
        {
            return ['result' => 'failed', 'message' => $this->lang->zai->getChatFailed . (($this->app->config->debug && !empty($result['message'])) ? '(' . $result['message'] . ')' : '')];
        }
        return $result;
    }

    /**
     * Update a chat in ZAI.
     *
     * @param  string $chatID
     * @param  array $data
     * @return array ['result' => 'success' | 'fail', 'data' => array, 'message' => 'error message']
     */
    public function updateChat($chatID, $data)
    {
        $postData = [];
        if(isset($data['title'])) $postData['title'] = $data['title'];

        if(isset($data['custom_data']))
        {
            $chatResult = $this->getChat($chatID);
            if($chatResult['result'] != 'success' || empty($chatResult['data']))
            {
                return $chatResult;
            }

            $postData['custom_data'] = array_merge($chatResult['data']['custom_data'] ?? [], $data['custom_data']);
        }

        $result = $this->callAPI("/v8/chat/conversations/$chatID", 'PUT', null, $postData);
        return $result;
    }

    /**
     * Update the title of a chat in ZAI.
     *
     * @param  string $chatID
     * @param  string $title
     * @return array ['result' => 'success' | 'fail', 'data' => array, 'message' => 'error message']
     */
    public function updateChatTitle($chatID, $title)
    {
        return $this->updateChat($chatID, ['title' => $title]);
    }

    /**
     * Generate a title for a chat in ZAI.
     *
     * @param  string $chatID
     * @return array ['result' => 'success' | 'fail', 'data' => string, 'message' => 'error message']
     */
    public function generateChatTitle($chatID)
    {
        $result = $this->callAPI("/v8/chat/conversations/$chatID/generate-title", 'POST', null, []);
        if($result['result'] != 'success' || empty($result['data']))
        {
            return ['result' => 'failed', 'message' => $this->lang->zai->generateChatTitleFailed . (($this->app->config->debug && !empty($result['message'])) ? '(' . $result['message'] . ')' : '')];
        }
        return $result;
    }
}
