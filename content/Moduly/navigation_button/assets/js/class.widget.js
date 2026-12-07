class CWidgetNavigationButton extends CWidget {
    onStart() {
        this._updateHeaderMode();
    }

    onEdit() {
        this._updateHeaderMode();
    }

    _updateHeaderMode() {
        this._target.classList.add('navigation-button-widget');
        this._target.classList.toggle('navigation-button-view-mode', !this.isEditMode());
    }
}
