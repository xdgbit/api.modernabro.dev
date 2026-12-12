<?php

namespace App\Jobs;

use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use App\Models\Sys\SysData;
use App\Models\SysLog\SysLogSentSMS;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

use App\Http\Helpers\Classes\SmsAPI\SMSIR\SMSIR_UltraFastSend;
use App\Http\Helpers\Classes\SmsAPI\Melipayamak\Melipayamak_SendSMS;

class SendUltraFastSMS implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private array $parameters;
    private string $mobile_number;
    private string $for_reason;

    private string $service_name = '';

    private ?string $template_id = null;

    private ?SmsTemplate $sms_template = null;

    public $sys_log_sent_sms;

    public function __construct(
        array $parameters,
        string $mobile_number,
        string $for_reason
    ) {
        $this->parameters = $parameters;
        $this->mobile_number = $mobile_number;
        $this->for_reason = $for_reason;
    }

    /**
     * افزایش تعداد پیامک‌های ارسال‌شده
     */
    private function plus_sys_data_sms_count(): void
    {
        $sysData = SysData::where(
            'dev_title',
            'sent_sms_irr_total_count'
        )->first();

        if (!$sysData) {
            $sysData = new SysData();

            $sysData->title = 'تعداد پیامک ارسالی';
            $sysData->dev_title = 'sent_sms_irr_total_count';
            $sysData->value = 1;
        } else {
            $sysData->value = (double) $sysData->value + 1;
        }

        $sysData->save();
    }

    /**
     * دریافت قالب پیامکی از دیتابیس
     */
    private function get_sms_template(): SmsTemplate
    {
        $template = SmsTemplate::where(
            'name',
            $this->for_reason
        )->first();

        if (!$template) {
            throw new \RuntimeException(
                "قالب پیامکی با نام {$this->for_reason} پیدا نشد."
            );
        }

        if (!$template->is_active) {
            throw new \RuntimeException(
                "قالب پیامکی {$this->for_reason} غیرفعال است."
            );
        }

        return $template;
    }

    /**
     * انتخاب شناسه قالب متناسب با پنل فعال
     */
    private function resolve_template_id(
        SmsProvider $provider,
        SmsTemplate $template
    ): string {
        $templateId = match ($provider->provider) {
            'sms_ir' => $template->sms_ir_template_id,
            'melipayamak' => $template->melipayamak_body_id,
            default => null,
        };

        if ($templateId === null || trim((string) $templateId) === '') {
            throw new \RuntimeException(
                "شناسه قالب {$this->for_reason} برای پنل {$provider->provider} تنظیم نشده است."
            );
        }

        return (string) $templateId;
    }

    /**
     * ساخت لاگ ارسال پیامک
     */
    private function create_sent_log(): SysLogSentSMS
    {
        $log = new SysLogSentSMS();

        $log->set_default_data();
        $log->to = $this->mobile_number;
        $log->for_reason = $this->for_reason;
        $log->msg_content = $this->get_content();
        $log->from_service_name = $this->service_name;

        $log->send_params = json_encode(
            $this->parameters,
            JSON_UNESCAPED_UNICODE
        );

        $log->save();

        return $log;
    }

    /**
     * ساخت متن نهایی پیامک برای لاگ
     */
    private function get_content(): string
    {
        if (!$this->sms_template) {
            return '';
        }

        // متن قالب در دیتابیس ذخیره نشده است؛
        // متن پیامک در پنل سرویس مدیریت می‌شود.
        return '';
    }

    /**
     * ساخت پارامترهای مورد نیاز SMS.ir
     */
    private function generate_parameter_array(): array
    {
        $prepared = [];

        foreach ($this->parameters as $key => $value) {
            $prepared[] = [
                'name' => $key,
                'value' => $value,
            ];
        }

        return $prepared;
    }

    /**
     * ساخت داده ارسالی SMS.ir
     */
    private function get_sms_ir_data(): array
    {
        return [
            'mobile' => $this->mobile_number,
            'templateId' => $this->template_id,
            'parameters' => $this->generate_parameter_array(),
        ];
    }

    /**
     * ذخیره پاسخ سرویس در لاگ
     */
    private function save_receive_response_log($response): void
    {
        if (!$this->sys_log_sent_sms) {
            return;
        }

        $this->sys_log_sent_sms->receive_response = json_encode(
            $response,
            JSON_UNESCAPED_UNICODE
        );

        $this->sys_log_sent_sms->save();
    }

    /**
     * ارسال پیامک از طریق پنل فعال
     */
    public function handle(): void
    {
        SmsProvider::initializeProviders();

        $provider = SmsProvider::where('is_active', true)->first();

        if (!$provider) {
            throw new \RuntimeException(
                'هیچ پنل پیامکی فعالی تنظیم نشده است.'
            );
        }

        try {
            // دریافت قالب از دیتابیس
            $this->sms_template = $this->get_sms_template();

            // انتخاب شناسه مخصوص پنل فعال
            $this->template_id = $this->resolve_template_id(
                $provider,
                $this->sms_template
            );

            switch ($provider->provider) {
                case 'sms_ir':

                    $this->service_name = 'smsir_ultra_fast';

                    $sms = new SMSIR_UltraFastSend();

                    $response = $sms->ultraFastSend(
                        $this->get_sms_ir_data()
                    );

                    break;

                case 'melipayamak':

                    $this->service_name = 'melipayamak_pattern';

                    $sms = new Melipayamak_SendSMS();

                    $response = $sms->sendPatternSMS(
                        $this->mobile_number,
                        $this->template_id,
                        $this->parameters
                    );

                    break;

                default:

                    throw new \RuntimeException(
                        'پنل پیامکی انتخاب‌شده معتبر نیست.'
                    );
            }

            // ثبت لاگ ارسال
            // $this->sys_log_sent_sms = $this->create_sent_log();
            // $this->save_receive_response_log($response);

            // افزایش تعداد پیامک‌های ارسال‌شده
            // $this->plus_sys_data_sms_count();

        } catch (\Throwable $exception) {

            report($exception);

            throw $exception;
        }
    }
}
