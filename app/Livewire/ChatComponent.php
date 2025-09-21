<?php
namespace App\Livewire;

use App\Events\MessageSendEvent;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatComponent extends Component
{
    public $user;
    public $sender_id;
    public $receiver_id;
    public $message  = '';
    public $messages = [];

    public function render()
    {
        return view('livewire.chat-component');
    }

    public function mount($user_id)
    {
        $this->sender_id   = Auth::user()->id;
        $this->receiver_id = $user_id;
        $this->user        = User::whereId($user_id)->first();

        $messages = Message::where(function ($query) {
            $query->where('sender_id', $this->sender_id)->where('receiver_id', $this->receiver_id);
        })->orWhere(function ($query) {
            $query->where('sender_id', $this->receiver_id)
                ->where('receiver_id', $this->sender_id);
        })->with('sender:id,name', 'receiver:id,name')->get();

        // $this->messages = $messages;

        foreach ($messages as $message) {
            $this->appendChatMessage($message);
        }
        // dd($this->messages);
    }

    public function sendMessage()
    {
        $chatmessage              = new Message;
        $chatmessage->sender_id   = $this->sender_id;
        $chatmessage->receiver_id = $this->receiver_id;
        $chatmessage->message     = $this->message;
        $chatmessage->save();
        $this->appendChatMessage($chatmessage);
        broadcast(new MessageSendEvent($chatmessage))->toOthers();

        $this->message = '';
    }

    #[On('echo-private:chat-channel.{sender_id},MessageSendEvent')]
    public function listenForMessage($event)
    {
        $chatmessage = Message::whereId($event['message']['id'])->with('sender:id,name', 'receiver:id,name')->first();
        $this->appendChatMessage($chatmessage);
    }

    public function appendChatMessage($message)
    {
        $this->messages[] = [
            'id'       => $message->id,
            'message'  => $message->message,
            'sender'   => $message->sender->name,
            'receiver' => $message->receiver->name,
        ];
    }
}