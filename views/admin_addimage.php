<link rel="stylesheet" type="text/css" href="<?php echo get_bloginfo('wpurl') . '/wp-content/plugins/multilocations/css/custom.css'; ?>">

<div class="wrap">
    <div id="icon-options-general" class="icon32"><br /></div>
    <h2>Add Image</h2>

    <form method="post" action="" enctype="multipart/form-data">
        <div class="form">
             <table class="form-table">
                 <tr>
                     <td><label for="">Title/ Custom Text:</label></td>
                     <td> <input name="img_title" class="text-large" type="text" id="town_name" size="100" />  </td>
                 </tr>
                 <tr>
                    <td><label for="">Upload Images:</label> </td>
                    <td> <input type="file" name="image" accept=".jpeg,.jpg">   </td>
                </tr>
                <tr>
                    <td><label for="">Image Description:</label></td>
                    <td> <textarea name="img_description" class="text-large" rows="4"></textarea> </td>
                </tr>
                 <tr>
                     <td><input type="hidden" name="action" value="add">
                         <?php wp_nonce_field('add_image', '_wpnonce'); ?>
                     </td>
                     <td><?php submit_button('Add', 'button button-primary button-large', 'submit', false); ?></td>
                 </tr>

             </table>   
        </div>
    </form>
</div>    
<br><br>
  <table class="wp-list-table widefat fixed striped posts">
          <thead>
              <tr>
                <th> Image </th>
                <th> Image - Shortcode</th>
                <th> Image Name</th>
                <th> Image Title</th>
                <th> Image Description</th>
                <th> Action</th>
              </tr>
          </thead>
          <tbody>
              <?php foreach ($images as $image) : ?>
                <tr>
                    <td><img src="<?php echo $image->file_path; ?>" style="width: 100px">  </td>
                    <td> <span class="shortcode"><input type="text" onfocus="this.select();" readonly="readonly" value="[locationimage id=&quot;<?php echo $image->id; ?>&quot;]" class="large-text code"></span>
                    </td>    

                    <td class="file_name"><?php echo $image->file_name;?></td>
                    <td class="image_title"><?php echo $image->file_title;?></td>
                    <td class="image_desc"><?php echo $image->file_description;?></td>
                    <td> <button class="del_pic" data-id="<?php echo $image->id; ?>">Remove  </button>
                    <button class="edit_pic" data-id="<?php echo $image->id; ?>">Edit  </button>
                    <button class="update_pic" data-id="<?php echo $image->id; ?>" style="display: none">Save  </button> </td>
                </tr>
              <?php endforeach; ?>
          </tbody>
  </table>
  <?php  echo $customPagHTML ;?>


<script>

    jQuery( ".del_pic" ).click(function(e) {
      e.preventDefault();
      var image_id = jQuery(this).data('id');
      console.log(image_id);
        jQuery.ajax({
          type: "POST",
          url: "",
          data: {
            del_image: image_id,
            _wpnonce: '<?php echo wp_create_nonce('delete_image'); ?>'
          },
          success: function(data){
             location.reload();
          }
        });
    });

    jQuery( ".edit_pic" ).click(function() {
      jQuery(this).hide();
      jQuery(this).next('.update_pic').show();
      var img_title = jQuery(this).parent('td').siblings('.image_title').text();
      jQuery(this).parent('td').siblings('.image_title').empty();
      jQuery(this).parent('td').siblings('.image_title').append('<input class="img_title" type="text" value="'+img_title+'">');

      var img_desc = jQuery(this).parent('td').siblings('.image_desc').text();
      jQuery(this).parent('td').siblings('.image_desc').empty();
      jQuery(this).parent('td').siblings('.image_desc').append('<textarea class="img_desc">'+img_desc+'</textarea>');


        jQuery( ".img_desc" ).keyup(function() {
          var val = jQuery(this).val();
          jQuery(this).text(val);
        })
        jQuery( ".update_pic" ).click(function() {
          var image_id = jQuery(this).data('id');
          var img_title = jQuery(this).parent('td').siblings('.image_title').children('.img_title').val();
          var img_desc = jQuery(this).parent('td').siblings('.image_desc').children('.img_desc').text();
          var file_name = jQuery(this).parent('td').siblings('.file_name').text();


            jQuery.ajax({
              type: "POST",
              url: "",
              data: {
                update_image: image_id,
                image_title: img_title,
                image_desc: img_desc,
                file_name: file_name,
                _wpnonce: '<?php echo wp_create_nonce('update_image'); ?>'
              },
              success: function(data){
                 location.reload();
              }
            });
        });

    });

    

    

</script>
