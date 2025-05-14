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
  /*leann andrewb new fields for page "Delivery and Payment"*/
  orderDeliveryStandart: `${prefixClassName}__orderDeliveryStandart`,
  orderManipulator: `${prefixClassName}__orderManipulator`,
  orderDeliveryFast: `${prefixClassName}__orderDeliveryFast`,
  orderDeliveryTime: `${prefixClassName}__orderDeliveryTime`,
  orderLoaderHouse: `${prefixClassName}__orderLoaderHouse`,
  orderLoaderElevator: `${prefixClassName}__orderLoaderElevator`,
  orderLoaderFloor: `${prefixClassName}__orderLoaderFloor`,
  orderLoaderFloorNumber: `${prefixClassName}__orderLoaderFloorNumber`,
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
    /*leann andrewb new fields for page "Delivery and Payment"*/
    document
      .getElementById(classNames.orderManipulator)
      .addEventListener("change", this.setTotalValue2());  
    document
      .getElementById(classNames.orderDeliveryFast)
      .addEventListener("change", this.setTotalValue2());    
    document
      .getElementById(classNames.orderDeliveryTime)
      .addEventListener("change", this.setTotalValue2());    
    document
      .getElementById(classNames.orderLoaderHouse)
      .addEventListener("change", this.setTotalValue2());  
    document
      .getElementById(classNames.orderLoaderElevator)
      .addEventListener("change", this.setTotalValue2());  
    document
      .getElementById(classNames.orderLoaderFloor)
      .addEventListener("change", this.setTotalValue2());      
    document
      .getElementById(classNames.orderLoaderFloorNumber)
      .addEventListener("change", this.setTotalValue2());      
    document
      .getElementById(classNames.orderDeliveryStandart)
      .addEventListener("change", this.setTotalValue2());        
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

  /*leann andrewb new fields for page "Delivery and Payment"*/
  setTotalValue2 = (name) => (e) => {
    const target = e.target;    
    if(target.id == "corsik_yaDeliveryMap__orderLoaderFloorNumber" && document.getElementById("corsik_yaDeliveryMap__orderLoaderFloor").checked == false){
      return false;
    }  
    if(target.id == "corsik_yaDeliveryMap__orderLoaderFloor" && (document.getElementById("corsik_yaDeliveryMap__orderLoaderFloorNumber").value > 0) == false){
      document.getElementById("floorEmptyError").style.display = "block";
    }else{
      document.getElementById("floorEmptyError").style.display = "none";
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
