/*
You can use this file with your scripts.
It will not be overwritten when you upgrade solution.
*/
$(document).ready(function(){
    //$('.megadrop').append('<div class="popup"><a href="#" class="close jqmClose"><i></i></a></div>');
    $('.megadrop .popup').on('click',function(){
        $('.megadrop').hide();
        $('body').removeClass('catshow');
    })
$('.drop_spec a').on('click',function(e){
    e.preventDefault();
    if(!$('.megadrop').is(':visible')){
        $('.megadrop').show();
        $('body').addClass('catshow');
    }
})
})




    $(document).ready(function(){
        var $form = $('form[name^="addtocart"]');
        var calcModule = (function() {
           var price_v,
               area_v,
               volume_v,
               weight_v;
           var $price,
               $area,
               $kol,
               $volume,
               $weight,
               dataLength,
               dataWidth,
               dataThickness;
    
            return { 
              load:function(){
                   price_v=$('#mini_calc_quant_price').val();
                   area_v=$('#mini_calc_quant_area').val();
                   volume_v=$('#mini_calc_quant_volume').val();
                   weight_v=$('#mini_calc_quant_weight').val();
                   $price=$('#mini_calc_quant_price');
                   $area=$('#mini_calc_quant_area');
                   $kol=$('.quant');
                   $volume=$('#mini_calc_quant_volume');
                   $weight=$('#mini_calc_quant_weight');
                   let d_src = $('.calc_mini_quant .counter_block.big_basket');
                   dataLength = parseFloat(d_src.attr('data-length'),2);
                   dataWidth = parseFloat(d_src.attr('data-width'),2);
                   dataThickness = parseFloat(d_src.attr('data-thickness'),2);
              },
              kol_f:function(){
                let o=this;
                $kol.change(function(){
                     o.kol_a($(this));
                  });
                  $kol.keyup(function(){
                    o.kol_a($(this));
                 });
              },   
             kol_a: function(el){
                this.count = Number(el.val());
                this.calc_shit('kol');
            },
            volume_f :function(){
                let o=this;
                  $volume.keyup(function(){
                      var v=$(this).val();
                      v = Number(v.replace(',','.'));
                      o.count = Math.ceil(v/volume_v);
                      o.calc_shit('volume');
                    })
                    $volume.on('blur',function(){
                        o.calc_shit();
                    })
              },
              
              area_f:function(){
                let o=this;
                  $area.keyup(function(){
                      var v=$(this).val();
                      v = Number(v.replace(',','.'));
                      o.count = Math.ceil(v/area_v);
                      o.calc_shit('area');
                    })
                    $area.on('blur',function(){
                      o.calc_shit();
                     })
              },
              
              price_f:function(){
                let o=this;
                  $price.keyup(function(){
                      var v=$(this).val();
                      v= Number(v.replace(',','.'));
                      o.count = Math.ceil(v/price_v);
                      o.calc_shit('price');
                  })
                  $price.on('blur',function(){
                    o.calc_shit();
                   })
              },
               
              weight_f:function(){
                let o=this;
                $weight.keyup(function(){
                      var v=$(this).val();
                      v= Number(v.replace(',','.'));
                      o.count = Math.ceil(v/weight_v);
                      o.calc_shit('weight',v,weight_v);
                })
                $weight.on('blur',function(){
                  o.calc_shit();
                 })
              },
              calc_shit: function(w,v,p){
                if(w != 'price'){
                  $price.val((this.count * price_v).toFixed(2));
                }
                if(w != 'weight'){
                  $weight.val((this.count * weight_v).toFixed(2));
                }
                
                
                if(w != 'kol'){
                  $kol.val(this.count);
                }
                if(w != 'area'){
                  //$area.val((this.count * area_v).toFixed(2));
                  //console.log((this.count * area_v).toFixed(2));
                  $area.val((this.count * dataLength * dataWidth).toFixed(2));
                }
                if(w != 'volume'){
                 // $volume.val((this.count * volume_v).toFixed(3));
                 //console.log((this.count * volume_v).toFixed(2));
                 //console.log(dataLength+' '+dataWidth+' '+dataThickness);
                 $volume.val(((this.count * dataLength * dataWidth * dataThickness)/1000).toFixed(3));
                }
                $('.buttons .btn').attr('data-quantity',$('.quant').val());
              },
              init:function(){
                  this.load();
                  this.kol_f();
                  this.volume_f();
                  this.area_f();
                  this.price_f();
                  this.weight_f();
                  
              }
            }
        }());
    
        
            calcModule.init();
   
    })
    
 