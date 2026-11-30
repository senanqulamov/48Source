<?php

namespace App\Livewire\Concerns;

use App\Services\ApprovalService;
use Illuminate\Database\Eloquent\Model;

/** The approval box on an order, contract or invoice page: send for approval, approve, reject. */
trait WithApproval
{
    public string $approvalNote = '';

    abstract protected function approvalDoc(): Model;

    public function requestApproval(ApprovalService $approvals): void
    {
        if ($this->attempt(fn () => $approvals->request($this->approvalDoc(), $this->me(), $this->approvalNote), 'Sent for approval. The approvers are told.')) {
            $this->approvalNote = '';
        }
    }

    public function decideApproval(ApprovalService $approvals, bool $approve): void
    {
        $step = $approvals->steps($this->approvalDoc())->firstWhere('status', 'pending');
        if (! $step) {
            $this->toast('Nothing is waiting for approval here.', 'alert');

            return;
        }
        if ($this->attempt(fn () => $approvals->decide($step, $this->me(), $approve, $this->approvalNote), $approve ? 'Approved.' : 'Rejected. The requester is told.')) {
            $this->approvalNote = '';
        }
    }
}
