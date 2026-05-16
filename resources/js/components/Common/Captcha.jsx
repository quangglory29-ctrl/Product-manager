import React, { useEffect, useRef, useImperativeHandle, forwardRef } from 'react';

const Captcha = forwardRef((props, ref) => {
    const captchaRef = useRef(null);
    const widgetIdRef = useRef(null);

    // Expose các hàm getResponse và reset cho Component cha
    useImperativeHandle(ref, () => ({
        getResponse: () => {
            if (widgetIdRef.current !== null) {
                return window.grecaptcha?.getResponse(widgetIdRef.current);
            }
            return '';
        },
        reset: () => {
            if (widgetIdRef.current !== null) {
                window.grecaptcha?.reset(widgetIdRef.current);
            }
        }
    }));

    useEffect(() => {
        let timerId;

        const renderCaptcha = () => {
            // Nếu đã render rồi hoặc ref chưa sẵn sàng thì bỏ qua
            if (!captchaRef.current || widgetIdRef.current !== null) {
                return;
            }

            // Kiểm tra xem script của Google đã sẵn sàng chưa
            if (!window.grecaptcha || !window.grecaptcha.render || !window.NOCAPTCHA_SITEKEY) {
                timerId = window.setTimeout(renderCaptcha, 300);
                return;
            }

            // Tiến hành render
            try {
                widgetIdRef.current = window.grecaptcha.render(captchaRef.current, {
                    sitekey: window.NOCAPTCHA_SITEKEY,
                    hl: props.locale === 'vi' ? 'vi' : 'en',
                });
            } catch (error) {
                console.error("Captcha render error:", error);
            }
        };

        renderCaptcha();

        return () => {
            if (timerId) {
                window.clearTimeout(timerId);
            }
        };
    }, []);

    return <div ref={captchaRef} className="captcha-container" style={{ marginBottom: '16px' }}></div>;
});

export default Captcha;
