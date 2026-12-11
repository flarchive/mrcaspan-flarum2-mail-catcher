import app from 'flarum/admin/app';
import FormModal from 'flarum/common/components/FormModal';
import Button from 'flarum/common/components/Button';

const t = (key, params) => app.translator.trans('mrcaspan-flarum2-mail-catcher.admin.' + key, params);

/**
 * Explains Log mode before it switches on. The rolling window is the page's global setting.
 * attrs: window, onconfirm()
 */
export default class LogModeModal extends FormModal {
  className() {
    return 'MailCatcher-logModal Modal--small';
  }

  title() {
    return t('log_modal_title');
  }

  content() {
    return (
      <div className="Modal-body">
        <p>{t('log_modal_text')}</p>
        <p>{t('log_modal_space', { window: this.attrs.window })}</p>
        <div className="MailCatcher-modalButtons">
          <Button className="Button Button--primary" type="submit" icon="fas fa-paper-plane">
            {t('log_modal_confirm')}
          </Button>
        </div>
      </div>
    );
  }

  onsubmit(e) {
    e.preventDefault();

    this.hide();
    this.attrs.onconfirm();
  }
}
