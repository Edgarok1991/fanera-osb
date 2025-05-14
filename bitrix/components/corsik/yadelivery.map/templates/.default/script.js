const moduleID = "yadelivery";
const prefixClassName = "corsik_yaDeliveryMap";
const prefixModuleID = "corsik_yaDelivery";
const classNames = {
  map: `${prefixClassName}__map`,
  address: `${prefixClassName}__addressDelivery`,
  orderPrice: `${prefixClassName}__orderPrice`,
  orderWeight: `${prefixClassName}__orderWeight`,
  total: `${prefixModuleID}__total`,
  totalPrice: `${prefixModuleID}__total__price`,
  route: `${prefixModuleID}__route`,
  routeValue: `${prefixModuleID}__route__value`,
};

class YaDeliveryMapComponent {
  constructor(api) {
    this.api = api;
    this.total = {};
    this.addressInput = document.getElementById(classNames.address);
    this.setSuggestionSettings();
    this.api.afterCalculate = this.onAfterCalculate;
  }

  setSuggestionSettings = () => {
    this.api.setSettings({
      ...this.getSettings(),
      yandex: {
        controls: true,
        options: {
          search: {
            size: "auto",
          },
        },
      },
      suggestionsFields: [
        {
          selector: `#${classNames.address}`,
          code: "ADDRESS",
        },
      ],
    });
  };

  init = () => {
    this.initEvents();
  };

  /**
   * result after delivery calculation
   * @param resultCalculate
   */
  onAfterCalculate = (resultCalculate) => {
    console.log(resultCalculate);
  };

  getSettings = () => {
    const parameters = window.jsonMapsParameters;

    if (_.isEmpty(parameters)) {
      return null;
    }

    const isPageMap = parameters?.displayMap === "PAGE";
    if (isPageMap) {
      parameters.selectors = {
        map: `#${classNames.map}`,
      };
    }

    return parameters;
  };

  initEvents = () => {
    document
      .getElementById(classNames.orderPrice)
      .addEventListener(
        "change",
        this.setTotalValue("PRICE_WITHOUT_DISCOUNT_VALUE")
      );
    document
      .getElementById(classNames.orderWeight)
      .addEventListener("change", this.setTotalValue("ORDER_WEIGHT"));
  };

  recalculateAddress = () => {
    const address = _.trim(this.addressInput.value);
    if (address) {
      window.onCalculateRoute(address, true);
    }
  };

  setTotalValue = (name) => (e) => {
    const target = e.target;
    if (target.value > 0) {
      this.total[name] = target.value;
      this.api.setResult({ TOTAL: this.total });
      this.recalculateAddress();
    }
  };
}

BX.ready(() => {
  const getApiYaDelivery = (name) => _.get(window, [moduleID, name], null);

  try {
    const yaDelivery = getApiYaDelivery("run");
    yaDelivery(true).then(() => {
      const api = getApiYaDelivery("api");
      const component = new YaDeliveryMapComponent(api);
      api.setSettings({ isCustomCalculate: true });
      			setTimeout(() => {
				component.init();
			}, 500);
    });
  } catch (e) {
    console.error(e);
  }
});
