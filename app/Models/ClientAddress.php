<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClientAddress extends Model
{
    use HasFactory;

    protected $fillable = ['client_id', 'address', 'location','city_id','area_id'];

    protected $casts = [
        'location' => 'array',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Delete the address unless something still has to be delivered there. Finished
     * requests keep their record without it (the foreign key forbids otherwise).
     *
     * @return bool false when it is still needed
     */
    public function removeIfUnused(): bool
    {
        $requests = ClientRequest::where('client_address_id', $this->id);

        if ((clone $requests)->where('status', 'pending')->exists()
            || Order::whereIn('client_request_id', (clone $requests)->select('id'))->whereNotNull('pharmacy_id')
                ->whereIn('status', ['preparing', 'delivering'])->exists()
            || HomeNurseRequest::where('address_id', $this->id)->whereIn('status', ['pending', 'scheduled', 'in_progress'])->exists()) {
            return false;
        }

        DB::transaction(function () use ($requests) {
            $requests->toBase()->update(['client_address_id' => null]);
            $this->delete();
        });

        return true;
    }
}
