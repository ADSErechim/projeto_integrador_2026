<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\ValidateUserOtpRequest;
use App\Models\EmailQueue;
use App\Models\UserOtp;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OtpController extends Controller
{
    public function request(Request $request)
    {
        $request->validate([
            'purpose' => ['required', 'string', 'in:email_change,account_deletion,change_plate_type,update_password,vehicle_deletion'],
        ]);

        $user = $request->user();
        $purpose = $request->input('purpose');
        $recipient = $user->email;

        if ($purpose === 'email_change') {
            if ($user->document_type === 'CNPJ') {
                // CNPJ: É OBRIGATÓRIO enviar o "new_email" na request
                $request->validate([
                    'new_email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                ]);

                if ($request->input('new_email') === $user->email) {
                    return response()->json([
                        'message' => 'O novo e-mail não pode ser idêntico ao e-mail atual.',
                    ], 422);
                }

                $recipient = $request->input('new_email');
            }
        }

        UserOtp::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->delete();

        $code = (string) random_int(100000, 999999);

        UserOtp::create([
            'user_id' => $user->id,
            'code' => Hash::make($code),
            'purpose' => $purpose,
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        EmailQueue::create(
            [
                'recipient' => $recipient,
                'subject'   => "Código de Verificação Solicitado",
                'template'  => 'verificationMail',
                'payload'   => [
                    'name'            => $user->name,
                    'code'            => $code,
                    'expires_minutes' => 10
                ],
            ]
        );

        return $this->success(null, 'Código de verificação enviado com sucesso.');
    }

    public function validateOtp(ValidateUserOtpRequest $request)
    {
        $user = $request->user();
        $code = $request->validated('code');
        $purpose = $request->validated('purpose');

        $otp = UserOtp::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->where('expires_at', '>', Carbon::now())
            ->latest()
            ->first();

        if (!$otp || !Hash::check($code, $otp->code)) {
            return response()->json([
                'message' => 'Código OTP inválido ou expirado.',
            ], 422);
        }

        // Marca como consumido
        $otp->update(['used_at' => Carbon::now()]);

        // Retorna um token assinado/temporário caso a ação precise de confirmação posterior
        $actionToken = Str::random(60);
        cache()->put("action_token:{$actionToken}", [
            'user_id' => $user->id,
            'purpose' => $purpose,
        ], now()->addMinutes(15));

        return $this->success(
            [
                'action_token' => $actionToken
            ],
            'Código validado com sucesso.'
        );
    }
}
